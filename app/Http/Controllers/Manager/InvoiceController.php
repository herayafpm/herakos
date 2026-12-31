<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Tenancy;
use App\Services\AccessService;
use App\Services\BillingService;
use App\Services\InstallmentService;
use App\Services\PaymentService;
use App\Support\Permissions;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    public function __construct(
        private AccessService $access,
        private BillingService $billing,
        private PaymentService $payments,
        private InstallmentService $installments,
    ) {}

    public function index(Request $request): Response
    {
        $propertyIds = $this->viewPropertyIds($request);
        abort_if($propertyIds === [], 403);

        $query = Invoice::query()
            ->with(['property', 'tenancy.unit', 'tenancy.tenant', 'payments'])
            ->withCount('installments')
            ->whereIn('property_id', $propertyIds);

        if ($request->filled('property_id')) {
            $query->where('property_id', (int) $request->integer('property_id'));
        }

        $status = (string) $request->query('status', '');

        if (in_array($status, ['unpaid', 'partial', 'paid', 'cancelled', 'overdue'], true)) {
            if ($status === 'overdue') {
                $query->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])
                    ->whereDate('due_date', '<', today());
            } else {
                $query->where('status', $status);
            }
        }

        if ($request->filled('q')) {
            $keyword = '%'.$request->string('q')->trim().'%';
            $query->where(function ($inner) use ($keyword): void {
                $inner->where('invoice_number', 'like', $keyword)
                    ->orWhereHas('tenancy.tenant', fn ($tenant) => $tenant->where('name', 'like', $keyword))
                    ->orWhereHas('tenancy.unit', fn ($unit) => $unit->where('name', 'like', $keyword));
            });
        }

        $invoices = $query->orderByDesc('due_date')->orderByDesc('id')->paginate(20)->withQueryString();

        $open = Invoice::query()
            ->with('payments')
            ->whereIn('property_id', $propertyIds)
            ->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])
            ->get();

        return Inertia::render('Manage/Invoices/Index', [
            'invoices' => $invoices->through(fn (Invoice $invoice): array => $this->row($invoice, $request))->toArray(),
            'properties' => Property::query()->whereIn('id', $propertyIds)->orderBy('name')->get(['id', 'name'])->map(fn (Property $p): array => ['id' => $p->id, 'name' => $p->name])->all(),
            'summary' => [
                'outstanding' => (float) $open->sum(fn (Invoice $invoice): float => $invoice->remainingAmount()),
                'overdue' => (float) $open->filter(fn (Invoice $invoice): bool => $invoice->isOverdue())->sum(fn (Invoice $invoice): float => $invoice->remainingAmount()),
                'overdue_count' => $open->filter(fn (Invoice $invoice): bool => $invoice->isOverdue())->count(),
            ],
            'filters' => [
                'property_id' => $request->integer('property_id') ?: null,
                'status' => $status,
                'q' => (string) $request->query('q', ''),
            ],
            'canGenerate' => $request->user()->isManager() || collect($propertyIds)->contains(fn (int $id): bool => $request->user()->hasPermissionOn($id, Permissions::INVOICES_MANAGE)),
        ]);
    }

    public function show(Request $request, Invoice $invoice): Response
    {
        $this->access->authorize($request->user(), $invoice->property_id);

        $invoice->load([
            'property',
            'tenancy.unit',
            'tenancy.tenant',
            'payments.verifier',
            'payments.recorder',
            'payments.installment',
            'installments.payments',
        ]);

        return Inertia::render('Manage/Invoices/Show', [
            'invoice' => [
                ...$this->row($invoice, $request),
                'installments' => $invoice->installments->map(fn ($installment): array => [
                    'id' => $installment->id,
                    'installment_no' => $installment->installment_no,
                    'amount' => (float) $installment->amount,
                    'paid' => $installment->paidAmount(),
                    'remaining' => $installment->remainingAmount(),
                    'due_date' => $installment->due_date->toDateString(),
                    'status' => $installment->status(),
                    'status_label' => $installment->statusLabel(),
                    'status_color' => $installment->statusColor(),
                    'overdue' => $installment->isOverdue(),
                    'has_pending' => $installment->hasPendingPayment(),
                ])->all(),
                'period_start' => $invoice->period_start->toDateString(),
                'period_end' => $invoice->period_end->toDateString(),
                'due_date' => $invoice->due_date->toDateString(),
                'notes' => $invoice->notes,
                'tenancy_id' => $invoice->tenancy_id,
                'property' => $invoice->property?->name,
                'unit' => $invoice->tenancy?->unit?->name,
                'tenant' => $invoice->tenancy?->tenant?->name,
                'tenant_phone' => $invoice->tenancy?->tenant?->phone,
                'payments' => $invoice->payments->map(fn (Payment $payment): array => [
                    'id' => $payment->id,
                    'amount' => (float) $payment->amount,
                    'method' => $payment->method,
                    'method_label' => $payment->methodLabel(),
                    'installment_no' => $payment->installment?->installment_no,
                    'status' => $payment->status,
                    'status_label' => $payment->statusLabel(),
                    'status_color' => $payment->statusColor(),
                    'proof_url' => $payment->proof_path ? route('manage.payments.proof', $payment) : null,
                    'paid_at' => $payment->paid_at?->format('Y-m-d H:i'),
                    'verified_at' => $payment->verified_at?->format('Y-m-d H:i'),
                    'verifier' => $payment->verifier?->name ?? $payment->recorder?->name,
                    'rejection_reason' => $payment->rejection_reason,
                    'notes' => $payment->notes,
                ])->all(),
            ],
            'canManage' => $request->user()->hasPermissionOn($invoice->property_id, Permissions::INVOICES_MANAGE),
            'canRecord' => $request->user()->hasPermissionOn($invoice->property_id, Permissions::PAYMENTS_RECORD),
            'canVerify' => $request->user()->hasPermissionOn($invoice->property_id, Permissions::PAYMENTS_VERIFY),
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $user = $request->user();
        $propertyIds = array_values(array_filter(
            $user->accessiblePropertyIds(),
            fn (int $id): bool => $user->hasPermissionOn($id, Permissions::INVOICES_MANAGE),
        ));

        abort_if($propertyIds === [], 403);

        $created = 0;

        Tenancy::query()
            ->whereIn('property_id', $propertyIds)
            ->where('status', Tenancy::STATUS_ACTIVE)
            ->orderBy('id')
            ->chunkById(100, function ($tenancies) use (&$created): void {
                foreach ($tenancies as $tenancy) {
                    $created += count($this->billing->generateForTenancy($tenancy));
                }
            });

        return back()->with('success', $created > 0
            ? "{$created} tagihan baru berhasil dibuat."
            : 'Tidak ada tagihan baru yang perlu dibuat saat ini.');
    }

    public function storeManualPayment(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->access->authorize($request->user(), $invoice->property_id, Permissions::PAYMENTS_RECORD);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'installment_id' => ['nullable', 'integer'],
            'method' => ['required', 'in:qris,transfer,cash'],
            'paid_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $this->payments->recordManualInvoicePayment($invoice, [
            ...$validated,
            'proof' => $request->file('proof'),
        ], $request->user());

        return back()->with('success', 'Pembayaran manual berhasil dicatat.');
    }

    public function storeInstallments(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->access->authorize($request->user(), $invoice->property_id, Permissions::INVOICES_MANAGE);

        $validated = $request->validate([
            'installment_count' => ['required', 'integer', 'between:2,12'],
            'first_due_date' => ['required', 'date'],
        ], [
            'installment_count.required' => 'Jumlah cicilan wajib diisi.',
            'first_due_date.required' => 'Tanggal jatuh tempo cicilan pertama wajib diisi.',
        ]);

        $created = $this->installments->createPlan(
            $invoice,
            $request->user(),
            (int) $validated['installment_count'],
            Carbon::parse($validated['first_due_date']),
        );

        return back()->with('success', 'Rencana cicilan '.count($created).'x berhasil dibuat.');
    }

    public function destroyInstallments(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->access->authorize($request->user(), $invoice->property_id, Permissions::INVOICES_MANAGE);

        $this->installments->deletePlan($invoice, $request->user());

        return back()->with('success', 'Rencana cicilan berhasil dihapus.');
    }

    public function cancel(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->access->authorize($request->user(), $invoice->property_id, Permissions::INVOICES_MANAGE);

        if ($invoice->paidAmount() > 0) {
            throw ValidationException::withMessages(['invoice' => 'Tagihan yang sudah memiliki pembayaran terverifikasi tidak dapat dibatalkan.']);
        }

        if ($invoice->status === Invoice::STATUS_CANCELLED) {
            return back()->with('error', 'Tagihan ini sudah dibatalkan.');
        }

        $invoice->update(['status' => Invoice::STATUS_CANCELLED]);

        $this->access->logActivity(
            'invoice.cancelled',
            "Tagihan {$invoice->invoice_number} dibatalkan.",
            $invoice->property_id,
            $invoice,
            ['invoice_number' => $invoice->invoice_number],
        );

        return back()->with('success', 'Tagihan berhasil dibatalkan.');
    }

    /**
     * @return list<int>
     */
    private function viewPropertyIds(Request $request): array
    {
        $user = $request->user();

        return array_values(array_filter(
            $user->accessiblePropertyIds(),
            fn (int $id): bool => $user->hasPermissionOn($id, Permissions::INVOICES_MANAGE)
                || $user->hasPermissionOn($id, Permissions::PAYMENTS_VERIFY)
                || $user->hasPermissionOn($id, Permissions::PAYMENTS_RECORD),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Invoice $invoice, Request $request): array
    {
        return [
            'id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'property_id' => $invoice->property_id,
            'property' => $invoice->property?->name,
            'unit' => $invoice->tenancy?->unit?->name,
            'tenant' => $invoice->tenancy?->tenant?->name,
            'period_start' => $invoice->period_start->toDateString(),
            'period_end' => $invoice->period_end->toDateString(),
            'due_date' => $invoice->due_date->toDateString(),
            'amount' => (float) $invoice->amount,
            'base_amount' => $invoice->baseAmount(),
            'late_fee_amount' => (float) $invoice->late_fee_amount,
            'late_fee_applied_at' => $invoice->late_fee_applied_at?->format('Y-m-d H:i'),
            'paid' => $invoice->paidAmount(),
            'remaining' => $invoice->remainingAmount(),
            'status' => $invoice->status,
            'status_label' => $invoice->statusLabel(),
            'status_color' => $invoice->statusColor(),
            'overdue' => $invoice->isOverdue(),
            'has_pending' => $invoice->hasPendingPayment(),
            'installments_count' => (int) ($invoice->installments_count ?? $invoice->installments()->count()),
            'can_manage' => $request->user()->hasPermissionOn($invoice->property_id, Permissions::INVOICES_MANAGE),
            'whatsapp_url' => $invoice->whatsappReminderUrl(),
        ];
    }
}
