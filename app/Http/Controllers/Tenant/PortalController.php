<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Tenancy;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PortalController extends Controller
{
    public function dashboard(Request $request): Response
    {
        $tenant = $this->tenant($request);
        $tenant->load(['property', 'user']);

        $tenancies = Tenancy::query()
            ->with(['unit', 'property'])
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('start_date')
            ->get();

        $activeTenancy = $tenancies->first(fn (Tenancy $tenancy): bool => $tenancy->status === Tenancy::STATUS_ACTIVE)
            ?? $tenancies->first();

        $invoices = Invoice::query()
            ->with(['property', 'tenancy.unit', 'payments'])
            ->whereHas('tenancy', fn ($query) => $query->where('tenant_id', $tenant->id))
            ->orderByDesc('due_date')
            ->orderByDesc('id')
            ->get();

        $open = $invoices->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL]);

        $payments = Payment::query()
            ->with(['invoice', 'booking'])
            ->whereIn('invoice_id', $invoices->pluck('id'))
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $announcements = Announcement::query()
            ->with('property')
            ->whereIn('property_id', $tenancies->pluck('property_id')->push($tenant->property_id)->filter()->unique()->values()->all())
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->latest('published_at')
            ->latest('id')
            ->limit(3)
            ->get();

        return Inertia::render('Portal/Dashboard', [
            'tenant' => [
                'name' => $tenant->name,
                'email' => $tenant->email,
                'phone' => $tenant->phone,
                'property' => $activeTenancy?->property?->name ?? $tenant->property?->name,
            ],
            'tenancy' => $activeTenancy ? [
                'id' => $activeTenancy->id,
                'unit' => $activeTenancy->unit?->name,
                'property' => $activeTenancy->property?->name,
                'start_date' => $activeTenancy->start_date->toDateString(),
                'end_date' => $activeTenancy->end_date?->toDateString(),
                'rent_amount' => (float) $activeTenancy->rent_amount,
                'billing_cycle_label' => $activeTenancy->cycleLabel(),
                'due_day' => $activeTenancy->due_day,
                'status' => $activeTenancy->status,
                'status_label' => $activeTenancy->statusLabel(),
            ] : null,
            'summary' => [
                'outstanding' => (float) $open->sum(fn (Invoice $invoice): float => $invoice->remainingAmount()),
                'unpaid_count' => $open->count(),
                'overdue_count' => $open->filter(fn (Invoice $invoice): bool => $invoice->isOverdue())->count(),
                'pending_count' => $payments->where('status', Payment::STATUS_PENDING)->count()
                    + $invoices->filter(fn (Invoice $invoice): bool => $invoice->hasPendingPayment() && ! $payments->contains('invoice_id', $invoice->id))->count(),
                'paid_total' => (float) $invoices->sum(fn (Invoice $invoice): float => $invoice->paidAmount()),
            ],
            'invoices' => $invoices->take(5)->map(fn (Invoice $invoice): array => [
                'id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'property' => $invoice->property?->name,
                'unit' => $invoice->tenancy?->unit?->name,
                'period_start' => $invoice->period_start->toDateString(),
                'period_end' => $invoice->period_end->toDateString(),
                'due_date' => $invoice->due_date->toDateString(),
                'amount' => (float) $invoice->amount,
                'late_fee_amount' => (float) $invoice->late_fee_amount,
                'remaining' => $invoice->remainingAmount(),
                'status' => $invoice->status,
                'status_label' => $invoice->statusLabel(),
                'status_color' => $invoice->statusColor(),
                'overdue' => $invoice->isOverdue(),
                'has_pending' => $invoice->hasPendingPayment(),
            ])->all(),
            'payments' => $payments->map(fn (Payment $payment): array => [
                'id' => $payment->id,
                'amount' => (float) $payment->amount,
                'method_label' => $payment->methodLabel(),
                'status_label' => $payment->statusLabel(),
                'status_color' => $payment->statusColor(),
                'invoice_number' => $payment->invoice?->invoice_number,
                'invoice_id' => $payment->invoice_id,
                'paid_at' => $payment->paid_at?->format('Y-m-d H:i'),
            ])->all(),
            'announcements' => $announcements->map(fn (Announcement $announcement): array => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'body' => $announcement->body,
                'property' => $announcement->property?->name,
                'published_at' => $announcement->published_at?->format('Y-m-d H:i'),
                'published_label' => $announcement->published_at?->diffForHumans(),
            ])->all(),
        ]);
    }

    public function payments(Request $request): Response
    {
        $tenant = $this->tenant($request);

        $payments = Payment::query()
            ->with(['invoice'])
            ->whereHas('invoice.tenancy', fn ($query) => $query->where('tenant_id', $tenant->id))
            ->orderByDesc('created_at')
            ->get();

        return Inertia::render('Portal/Payments', [
            'payments' => $payments->map(fn (Payment $payment): array => [
                'id' => $payment->id,
                'invoice_number' => $payment->invoice?->invoice_number,
                'invoice_id' => $payment->invoice_id,
                'amount' => (float) $payment->amount,
                'method_label' => $payment->methodLabel(),
                'status' => $payment->status,
                'status_label' => $payment->statusLabel(),
                'status_color' => $payment->statusColor(),
                'paid_at' => $payment->paid_at?->format('Y-m-d H:i'),
                'verified_at' => $payment->verified_at?->format('Y-m-d H:i'),
                'rejection_reason' => $payment->rejection_reason,
                'notes' => $payment->notes,
            ])->all(),
        ]);
    }

    private function tenant(Request $request): Tenant
    {
        $tenant = $request->user()->tenant;

        abort_if($tenant === null, 403, 'Akun Anda belum tertaut ke data penghuni. Hubungi pengelola properti.');

        return $tenant;
    }
}
