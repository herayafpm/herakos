<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Tenant;
use App\Services\PaymentService;
use App\Services\QrCodeRenderer;
use App\Services\QrisPayloadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class InvoiceController extends Controller
{
    public function __construct(
        private PaymentService $payments,
        private QrisPayloadService $qris,
        private QrCodeRenderer $qrRenderer,
    ) {}

    public function index(Request $request): Response
    {
        $tenant = $this->tenant($request);

        $query = Invoice::query()
            ->with(['property', 'tenancy.unit', 'payments'])
            ->withCount('installments')
            ->whereHas('tenancy', fn ($inner) => $inner->where('tenant_id', $tenant->id));

        $status = (string) $request->query('status', '');

        if ($status === 'overdue') {
            $query->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])->whereDate('due_date', '<', today());
        } elseif (in_array($status, ['unpaid', 'partial', 'paid', 'cancelled'], true)) {
            $query->where('status', $status);
        }

        $invoices = $query->orderByDesc('due_date')->orderByDesc('id')->get();

        return Inertia::render('Portal/Invoices/Index', [
            'invoices' => $invoices->map(fn (Invoice $invoice): array => $this->row($invoice))->all(),
            'summary' => [
                'outstanding' => (float) $invoices->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])->sum(fn (Invoice $invoice): float => $invoice->remainingAmount()),
                'overdue_count' => $invoices->filter(fn (Invoice $invoice): bool => $invoice->isOverdue())->count(),
                'paid_count' => $invoices->where('status', Invoice::STATUS_PAID)->count(),
            ],
            'filters' => ['status' => $status],
        ]);
    }

    public function show(Request $request, Invoice $invoice): Response
    {
        $tenant = $this->tenant($request);
        $this->authorizeInvoice($invoice, $tenant);

        $invoice->load([
            'property.qris',
            'property.bankAccounts',
            'tenancy.unit',
            'tenancy.tenant',
            'payments.verifier',
            'payments.recorder',
            'payments.installment',
            'installments.payments',
        ]);

        $installments = $invoice->installments;
        $hasPlan = $installments->isNotEmpty();
        $totalRemaining = $invoice->remainingAmount();
        $selectedInstallment = null;

        if ($hasPlan) {
            $requestedId = (int) $request->integer('cicilan');
            $candidate = $requestedId ? $installments->firstWhere('id', $requestedId) : null;

            if ($candidate && ($candidate->remainingAmount() <= 0 || $candidate->hasPendingPayment())) {
                $candidate = null;
            }

            $selectedInstallment = $candidate ?? $installments->first(
                fn ($installment): bool => $installment->remainingAmount() > 0 && ! $installment->hasPendingPayment(),
            );
        }

        $payAmount = $hasPlan ? (float) ($selectedInstallment?->remainingAmount() ?? 0) : $totalRemaining;
        $hasPendingForPayment = $hasPlan ? (bool) $selectedInstallment?->hasPendingPayment() : $invoice->hasPendingPayment();

        $qrisData = null;
        $qrisSetting = $invoice->property?->qris;

        if (
            $payAmount > 0
            && $invoice->status !== Invoice::STATUS_CANCELLED
            && ! $hasPendingForPayment
            && $qrisSetting
            && $qrisSetting->is_active
        ) {
            try {
                $payload = $this->qris->generateDynamic($qrisSetting->payload, $payAmount);
                $qrisData = [
                    'merchant_name' => $qrisSetting->merchant_name,
                    'merchant_city' => $qrisSetting->merchant_city,
                    'amount' => $payAmount,
                    'image' => $this->qrRenderer->dataUri($payload, 380),
                ];
            } catch (Throwable $exception) {
                report($exception);
                $qrisData = null;
            }
        }

        $bankAccounts = $invoice->property?->bankAccounts
            ?->where('is_active', true)
            ->values()
            ->map(fn ($account): array => [
                'bank_name' => $account->bank_name,
                'account_number' => $account->account_number,
                'account_holder' => $account->account_holder,
            ])
            ->all() ?? [];

        return Inertia::render('Portal/Invoices/Show', [
            'invoice' => [
                ...$this->row($invoice),
                'property' => $invoice->property?->name,
                'unit' => $invoice->tenancy?->unit?->name,
                'tenant' => $invoice->tenancy?->tenant?->name,
                'notes' => $invoice->notes,
                'has_installments' => $hasPlan,
                'selected_installment_id' => $selectedInstallment?->id,
                'pay_amount' => $payAmount,
                'total_remaining' => $totalRemaining,
                'installments' => $installments->map(fn ($installment): array => [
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
                    'can_pay' => $installment->remainingAmount() > 0
                        && ! $installment->hasPendingPayment()
                        && $invoice->status !== Invoice::STATUS_CANCELLED,
                ])->all(),
                'payments' => $invoice->payments->map(fn (Payment $payment): array => [
                    'id' => $payment->id,
                    'amount' => (float) $payment->amount,
                    'installment_no' => $payment->installment?->installment_no,
                    'status' => $payment->status,
                    'method_label' => $payment->methodLabel(),
                    'status_label' => $payment->statusLabel(),
                    'status_color' => $payment->statusColor(),
                    'paid_at' => $payment->paid_at?->format('Y-m-d H:i'),
                    'verified_at' => $payment->verified_at?->format('Y-m-d H:i'),
                    'rejection_reason' => $payment->rejection_reason,
                    'notes' => $payment->notes,
                ])->all(),
            ],
            'qrisData' => $qrisData,
            'bankAccounts' => $bankAccounts,
            'canPay' => $payAmount > 0
                && $invoice->status !== Invoice::STATUS_CANCELLED
                && ! $hasPendingForPayment,
        ]);
    }

    public function pay(Request $request, Invoice $invoice): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $this->authorizeInvoice($invoice, $tenant);

        $validated = $request->validate([
            'method' => ['required', 'in:qris,transfer'],
            'installment_id' => ['nullable', 'integer'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'proof.required' => 'Bukti pembayaran wajib diunggah.',
            'proof.mimes' => 'Bukti pembayaran harus berupa JPG, PNG, atau PDF.',
            'proof.max' => 'Ukuran bukti pembayaran maksimal 5 MB.',
        ]);

        if ($validated['method'] === 'qris') {
            $qris = $invoice->property?->qris;

            if (! $qris || ! $qris->is_active) {
                throw ValidationException::withMessages([
                    'method' => 'QRIS belum tersedia untuk properti ini. Silakan pilih transfer bank.',
                ]);
            }
        }

        $this->payments->submitInvoicePayment(
            $invoice,
            $validated['method'],
            $request->file('proof'),
            $validated['notes'] ?? null,
            $request->user(),
            isset($validated['installment_id']) && $validated['installment_id'] ? (int) $validated['installment_id'] : null,
        );

        return redirect()
            ->route('portal.invoices.show', $invoice)
            ->with('success', 'Bukti pembayaran berhasil dikirim. Pengelola akan memverifikasi pembayaran Anda.');
    }

    private function tenant(Request $request): Tenant
    {
        $tenant = $request->user()->tenant;

        abort_if($tenant === null, 403, 'Akun Anda belum tertaut ke data penghuni. Hubungi pengelola properti.');

        return $tenant;
    }

    private function authorizeInvoice(Invoice $invoice, Tenant $tenant): void
    {
        $invoice->loadMissing('tenancy');

        abort_unless($invoice->tenancy && $invoice->tenancy->tenant_id === $tenant->id, 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Invoice $invoice): array
    {
        return [
            'id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'property' => $invoice->property?->name,
            'unit' => $invoice->tenancy?->unit?->name,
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
            'has_installments' => (int) ($invoice->installments_count ?? $invoice->installments()->count()) > 0,
            'has_qris' => (bool) ($invoice->property?->qris?->is_active ?? false),
        ];
    }
}
