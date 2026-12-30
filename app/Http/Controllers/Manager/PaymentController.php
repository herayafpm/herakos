<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Property;
use App\Services\AccessService;
use App\Services\PaymentService;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function __construct(
        private AccessService $access,
        private PaymentService $payments,
    ) {}

    public function index(Request $request): Response
    {
        $propertyIds = $this->viewPropertyIds($request);
        abort_if($propertyIds === [], 403);

        $query = Payment::query()
            ->with(['property', 'invoice.tenancy.unit', 'invoice.tenancy.tenant', 'booking.unit', 'verifier', 'recorder'])
            ->whereIn('property_id', $propertyIds);

        if ($request->filled('property_id')) {
            $query->where('property_id', (int) $request->integer('property_id'));
        }

        $status = (string) $request->query('status', '');

        if (in_array($status, ['pending', 'verified', 'rejected'], true)) {
            $query->where('status', $status);
        }

        $payments = $query->latest()->paginate(20)->withQueryString();

        $base = Payment::query()->whereIn('property_id', $propertyIds);

        return Inertia::render('Manage/Payments/Index', [
            'payments' => $payments->through(function (Payment $payment) use ($request): array {
                return [
                    'id' => $payment->id,
                    'property_id' => $payment->property_id,
                    'property' => $payment->property?->name,
                    'type' => $payment->booking_id ? 'DP Booking' : 'Tagihan',
                    'reference' => $payment->booking?->booking_code ?? $payment->invoice?->invoice_number,
                    'invoice_id' => $payment->invoice_id,
                    'invoice_number' => $payment->invoice?->invoice_number,
                    'booking_code' => $payment->booking?->booking_code,
                    'payer' => $payment->booking?->guest_name ?? $payment->invoice?->tenancy?->tenant?->name,
                    'unit' => $payment->booking?->unit?->name ?? $payment->invoice?->tenancy?->unit?->name,
                    'amount' => (float) $payment->amount,
                    'method' => $payment->method,
                    'method_label' => $payment->methodLabel(),
                    'status' => $payment->status,
                    'status_label' => $payment->statusLabel(),
                    'status_color' => $payment->statusColor(),
                    'proof_url' => $payment->proof_path ? route('manage.payments.proof', $payment) : null,
                    'paid_at' => $payment->paid_at?->format('Y-m-d H:i'),
                    'verified_at' => $payment->verified_at?->format('Y-m-d H:i'),
                    'verifier' => $payment->verifier?->name ?? $payment->recorder?->name,
                    'rejection_reason' => $payment->rejection_reason,
                    'notes' => $payment->notes,
                    'created_at' => $payment->created_at?->format('Y-m-d H:i'),
                    'can_verify' => $request->user()->hasPermissionOn($payment->property_id, Permissions::PAYMENTS_VERIFY)
                        && $payment->status === Payment::STATUS_PENDING,
                ];
            })->toArray(),
            'properties' => Property::query()->whereIn('id', $propertyIds)->orderBy('name')->get(['id', 'name'])->map(fn (Property $p): array => ['id' => $p->id, 'name' => $p->name])->all(),
            'summary' => [
                'pending_count' => (clone $base)->where('status', Payment::STATUS_PENDING)->count(),
                'pending_amount' => (float) (clone $base)->where('status', Payment::STATUS_PENDING)->sum('amount'),
                'verified_count' => (clone $base)->where('status', Payment::STATUS_VERIFIED)->count(),
                'verified_amount' => (float) (clone $base)->where('status', Payment::STATUS_VERIFIED)->sum('amount'),
            ],
            'filters' => [
                'property_id' => $request->integer('property_id') ?: null,
                'status' => $status,
            ],
        ]);
    }

    public function proof(Request $request, Payment $payment): StreamedResponse
    {
        $user = $request->user();

        abort_unless($user->hasPermissionOn($payment->property_id, Permissions::PAYMENTS_VERIFY)
            || $user->hasPermissionOn($payment->property_id, Permissions::PAYMENTS_RECORD)
            || $user->hasPermissionOn($payment->property_id, Permissions::INVOICES_MANAGE)
            || $user->hasPermissionOn($payment->property_id, Permissions::BOOKINGS_VERIFY)
            || $user->hasPermissionOn($payment->property_id, Permissions::BOOKINGS_VIEW), 403);

        abort_unless($payment->proof_path && Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->response($payment->proof_path);
    }

    public function verify(Request $request, Payment $payment): RedirectResponse
    {
        $this->access->authorize($request->user(), $payment->property_id);

        $isBooking = $payment->booking_id !== null;
        $allowed = $isBooking
            ? ($request->user()->hasPermissionOn($payment->property_id, Permissions::BOOKINGS_VERIFY)
                || $request->user()->hasPermissionOn($payment->property_id, Permissions::PAYMENTS_VERIFY))
            : $request->user()->hasPermissionOn($payment->property_id, Permissions::PAYMENTS_VERIFY);

        abort_unless($allowed, 403, 'Anda tidak memiliki izin verifikasi pembayaran ini.');

        $this->payments->verify($payment, $request->user());

        return back()->with('success', $isBooking
            ? 'Pembayaran DP terverifikasi dan booking berstatus terkonfirmasi.'
            : 'Pembayaran terverifikasi dan status tagihan diperbarui.');
    }

    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        $this->access->authorize($request->user(), $payment->property_id);

        $isBooking = $payment->booking_id !== null;
        $allowed = $isBooking
            ? ($request->user()->hasPermissionOn($payment->property_id, Permissions::BOOKINGS_VERIFY)
                || $request->user()->hasPermissionOn($payment->property_id, Permissions::PAYMENTS_VERIFY))
            : $request->user()->hasPermissionOn($payment->property_id, Permissions::PAYMENTS_VERIFY);

        abort_unless($allowed, 403, 'Anda tidak memiliki izin verifikasi pembayaran ini.');

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $this->payments->reject($payment, $request->user(), $validated['rejection_reason']);

        return back()->with('success', 'Pembayaran ditolak dan pihak terkait telah diberi notifikasi.');
    }

    /**
     * @return list<int>
     */
    private function viewPropertyIds(Request $request): array
    {
        $user = $request->user();

        return array_values(array_filter(
            $user->accessiblePropertyIds(),
            fn (int $id): bool => $user->hasPermissionOn($id, Permissions::PAYMENTS_VERIFY)
                || $user->hasPermissionOn($id, Permissions::PAYMENTS_RECORD)
                || $user->hasPermissionOn($id, Permissions::INVOICES_MANAGE)
                || $user->hasPermissionOn($id, Permissions::BOOKINGS_VERIFY)
                || $user->hasPermissionOn($id, Permissions::BOOKINGS_VIEW),
        ));
    }
}
