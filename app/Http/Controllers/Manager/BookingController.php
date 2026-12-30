<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Property;
use App\Services\AccessService;
use App\Services\BookingService;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function __construct(
        private AccessService $access,
        private BookingService $bookings,
    ) {}

    public function index(Request $request): Response
    {
        $propertyIds = $this->viewPropertyIds($request);
        abort_if($propertyIds === [], 403);

        $query = Booking::query()
            ->with(['property', 'unit', 'tenancy'])
            ->whereIn('property_id', $propertyIds);

        if ($request->filled('property_id')) {
            $query->where('property_id', (int) $request->integer('property_id'));
        }

        if ($request->filled('status') && array_key_exists((string) $request->query('status'), $this->statusOptions())) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('q')) {
            $keyword = '%'.$request->string('q')->trim().'%';
            $query->where(function ($inner) use ($keyword): void {
                $inner->where('booking_code', 'like', $keyword)
                    ->orWhere('guest_name', 'like', $keyword)
                    ->orWhere('guest_email', 'like', $keyword)
                    ->orWhere('guest_phone', 'like', $keyword);
            });
        }

        $bookings = $query->latest()->get();

        $payments = Payment::query()
            ->whereIn('booking_id', $bookings->pluck('id'))
            ->latest()
            ->get()
            ->groupBy('booking_id');

        return Inertia::render('Manage/Bookings/Index', [
            'bookings' => $bookings->map(function (Booking $booking) use ($payments, $request): array {
                $bookingPayments = $payments->get($booking->id, collect());
                $pending = $bookingPayments->firstWhere('status', Payment::STATUS_PENDING);

                return [
                    'id' => $booking->id,
                    'booking_code' => $booking->booking_code,
                    'property_id' => $booking->property_id,
                    'property' => $booking->property?->name,
                    'unit' => $booking->unit?->name,
                    'guest_name' => $booking->guest_name,
                    'guest_email' => $booking->guest_email,
                    'guest_phone' => $booking->guest_phone,
                    'start_date' => $booking->start_date->toDateString(),
                    'end_date' => $booking->end_date->toDateString(),
                    'duration_count' => $booking->duration_count,
                    'billing_cycle_label' => $booking->cycleLabel(),
                    'rent_amount' => (float) $booking->rent_amount,
                    'total_rent' => (float) $booking->total_rent,
                    'dp_amount' => (float) $booking->dp_amount,
                    'dp_paid' => (float) $booking->verifiedDpAmount(),
                    'status' => $booking->status,
                    'status_label' => $booking->statusLabel(),
                    'status_color' => $booking->statusColor(),
                    'expires_at' => $booking->expires_at?->format('Y-m-d H:i'),
                    'expired' => $booking->isPendingExpired(),
                    'rejection_reason' => $booking->rejection_reason,
                    'notes' => $booking->notes,
                    'tenancy_id' => $booking->tenancy?->id,
                    'pending_payment' => $pending ? [
                        'id' => $pending->id,
                        'method' => $pending->method,
                        'method_label' => $pending->methodLabel(),
                        'amount' => (float) $pending->amount,
                    ] : null,
                    'payments' => $bookingPayments->map(fn (Payment $payment): array => [
                        'id' => $payment->id,
                        'amount' => (float) $payment->amount,
                        'method' => $payment->method,
                        'method_label' => $payment->methodLabel(),
                        'status' => $payment->status,
                        'status_label' => $payment->statusLabel(),
                        'status_color' => $payment->statusColor(),
                        'proof_url' => $payment->proof_path ? route('manage.payments.proof', $payment) : null,
                        'paid_at' => $payment->paid_at?->format('Y-m-d H:i'),
                        'rejection_reason' => $payment->rejection_reason,
                        'notes' => $payment->notes,
                    ])->all(),
                    'guest_url' => route('public.booking.show', $booking->guest_token),
                    'can_verify' => $request->user()->hasPermissionOn($booking->property_id, Permissions::BOOKINGS_VERIFY)
                        || $request->user()->hasPermissionOn($booking->property_id, Permissions::PAYMENTS_VERIFY),
                    'can_manage' => $request->user()->hasPermissionOn($booking->property_id, Permissions::BOOKINGS_MANAGE),
                    'check_in_ready' => $booking->status === Booking::STATUS_CONFIRMED
                        && $booking->start_date->lte(today())
                        && $booking->tenancy === null,
                ];
            })->all(),
            'properties' => Property::query()->whereIn('id', $propertyIds)->orderBy('name')->get(['id', 'name'])->map(fn (Property $p): array => ['id' => $p->id, 'name' => $p->name])->all(),
            'statusOptions' => collect($this->statusOptions())->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])->values()->all(),
            'filters' => [
                'property_id' => $request->integer('property_id') ?: null,
                'status' => (string) $request->query('status', ''),
                'q' => (string) $request->query('q', ''),
            ],
        ]);
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $this->access->authorize($request->user(), $booking->property_id, Permissions::BOOKINGS_MANAGE);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $this->bookings->cancelByStaff($booking, $request->user(), $validated['reason'] ?? null);

        return back()->with('success', "Booking {$booking->booking_code} telah dibatalkan.");
    }

    public function convert(Request $request, Booking $booking): RedirectResponse
    {
        $this->access->authorize($request->user(), $booking->property_id, Permissions::BOOKINGS_MANAGE);

        $tenancy = $this->bookings->convertToTenancy($booking, $request->user());

        return redirect()
            ->route('manage.tenancies.show', $tenancy)
            ->with('success', "Booking {$booking->booking_code} berhasil dikonversi menjadi kontrak. DP telah dialokasikan ke tagihan pertama.");
    }

    /**
     * @return list<int>
     */
    private function viewPropertyIds(Request $request): array
    {
        $user = $request->user();

        return array_values(array_filter(
            $user->accessiblePropertyIds(),
            fn (int $id): bool => $user->hasPermissionOn($id, Permissions::BOOKINGS_VIEW)
                || $user->hasPermissionOn($id, Permissions::BOOKINGS_MANAGE)
                || $user->hasPermissionOn($id, Permissions::BOOKINGS_VERIFY),
        ));
    }

    /**
     * @return array<string, string>
     */
    private function statusOptions(): array
    {
        return [
            Booking::STATUS_PENDING_PAYMENT => 'Menunggu pembayaran',
            Booking::STATUS_WAITING_VERIFICATION => 'Menunggu verifikasi',
            Booking::STATUS_CONFIRMED => 'Terkonfirmasi',
            Booking::STATUS_CONVERTED => 'Dikonversi',
            Booking::STATUS_REJECTED => 'Ditolak',
            Booking::STATUS_EXPIRED => 'Kedaluwarsa',
            Booking::STATUS_CANCELLED => 'Dibatalkan',
        ];
    }
}
