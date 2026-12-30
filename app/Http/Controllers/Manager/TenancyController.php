<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Tenancy;
use App\Models\TenancyRenewal;
use App\Models\Tenant;
use App\Models\Unit;
use App\Services\AccessService;
use App\Services\BillingService;
use App\Support\Permissions;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TenancyController extends Controller
{
    public function __construct(
        private AccessService $access,
        private BillingService $billing,
    ) {}

    public function index(Request $request): Response
    {
        $propertyIds = $this->viewPropertyIds($request);
        abort_if($propertyIds === [] && ! $request->user()->isManager(), 403);

        $query = Tenancy::query()
            ->with(['property', 'unit', 'tenant', 'booking', 'invoices'])
            ->whereIn('property_id', $propertyIds);

        if ($request->filled('property_id')) {
            $query->where('property_id', (int) $request->integer('property_id'));
        }

        if ($request->filled('status') && in_array($request->query('status'), ['active', 'ended', 'cancelled'], true)) {
            $query->where('status', $request->query('status'));
        }

        $tenancies = $query->latest('start_date')->latest('id')->get();

        $pendingRenewals = TenancyRenewal::query()
            ->with(['tenancy.property', 'tenancy.unit', 'tenancy.tenant', 'requester'])
            ->where('status', TenancyRenewal::STATUS_PENDING)
            ->whereHas('tenancy', fn ($query) => $query->whereIn('property_id', $propertyIds))
            ->latest()
            ->get()
            ->map(fn (TenancyRenewal $renewal): array => [
                'id' => $renewal->id,
                'tenancy_id' => $renewal->tenancy_id,
                'property' => $renewal->tenancy?->property?->name,
                'unit' => $renewal->tenancy?->unit?->name,
                'tenant' => $renewal->tenancy?->tenant?->name,
                'current_end_date' => $renewal->tenancy?->end_date?->toDateString(),
                'duration_count' => $renewal->duration_count,
                'cycle_label' => strtolower($renewal->tenancy?->cycleLabel() ?? 'bulan'),
                'proposed_start_date' => $renewal->proposed_start_date->toDateString(),
                'proposed_end_date' => $renewal->proposed_end_date->toDateString(),
                'proposed_amount' => (float) $renewal->proposed_amount,
                'note' => $renewal->note,
                'created_label' => $renewal->created_at?->diffForHumans(),
                'can_review' => $request->user()->hasPermissionOn($renewal->tenancy->property_id, Permissions::TENANCIES_MANAGE),
            ])
            ->all();

        return Inertia::render('Manage/Tenancies/Index', [
            'tenancies' => $tenancies->map(fn (Tenancy $tenancy): array => $this->row($tenancy, $request))->all(),
            'renewals' => $pendingRenewals,
            'properties' => $this->properties($propertyIds),
            'filters' => [
                'property_id' => $request->integer('property_id') ?: null,
                'status' => (string) $request->query('status', ''),
            ],
            'options' => $this->formOptions($propertyIds),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'property_id' => ['required', 'integer', 'exists:properties,id'],
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'tenant_id' => ['nullable', 'integer', 'exists:tenants,id'],
            'new_tenant_name' => ['nullable', 'required_without:tenant_id', 'string', 'max:255'],
            'new_tenant_email' => ['nullable', 'email', 'max:255'],
            'new_tenant_phone' => ['nullable', 'string', 'max:30'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'rent_amount' => ['required', 'numeric', 'min:1'],
            'billing_cycle' => ['required', 'in:monthly,yearly'],
            'due_day' => ['required', 'integer', 'min:1', 'max:28'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $propertyId = (int) $validated['property_id'];
        $this->access->authorize($request->user(), $propertyId, Permissions::TENANCIES_MANAGE);

        $unit = Unit::query()->where('property_id', $propertyId)->find($validated['unit_id']);

        if (! $unit) {
            throw ValidationException::withMessages(['unit_id' => 'Unit tidak ditemukan di properti ini.']);
        }

        $start = Carbon::parse($validated['start_date'])->startOfDay();
        $end = isset($validated['end_date']) && $validated['end_date']
            ? Carbon::parse($validated['end_date'])->startOfDay()
            : null;

        $tenancy = DB::transaction(function () use ($validated, $propertyId, $unit, $start, $end, $request): Tenancy {
            $lockedUnit = Unit::query()->lockForUpdate()->findOrFail($unit->id);

            if ($lockedUnit->status === Unit::STATUS_INACTIVE) {
                throw ValidationException::withMessages(['unit_id' => 'Unit nonaktif tidak dapat disewakan.']);
            }

            $conflict = Tenancy::query()
                ->where('unit_id', $lockedUnit->id)
                ->where('status', Tenancy::STATUS_ACTIVE)
                ->whereDate('start_date', '<=', ($end ?? Carbon::create(9999, 12, 31))->toDateString())
                ->where(function ($query) use ($start): void {
                    $query->whereNull('end_date')->orWhereDate('end_date', '>=', $start->toDateString());
                })
                ->exists();

            if ($conflict) {
                throw ValidationException::withMessages([
                    'start_date' => 'Unit sudah memiliki kontrak aktif pada rentang tanggal tersebut.',
                ]);
            }

            if (! empty($validated['tenant_id'])) {
                $tenant = Tenant::query()->findOrFail($validated['tenant_id']);
            } else {
                $tenant = Tenant::create([
                    'property_id' => $propertyId,
                    'name' => $validated['new_tenant_name'],
                    'email' => $validated['new_tenant_email'] ?? null,
                    'phone' => $validated['new_tenant_phone'] ?? null,
                ]);
            }

            $tenancy = Tenancy::create([
                'property_id' => $propertyId,
                'unit_id' => $lockedUnit->id,
                'tenant_id' => $tenant->id,
                'start_date' => $start->toDateString(),
                'end_date' => $end?->toDateString(),
                'rent_amount' => $validated['rent_amount'],
                'billing_cycle' => $validated['billing_cycle'],
                'due_day' => (int) $validated['due_day'],
                'deposit_amount' => $validated['deposit_amount'] ?? 0,
                'status' => Tenancy::STATUS_ACTIVE,
                'notes' => $validated['notes'] ?? null,
            ]);

            $firstInvoice = $this->billing->createInvoiceForPeriod($tenancy, $start, $start);

            $this->access->logActivity(
                'tenancy.created',
                "Kontrak #{$tenancy->id} untuk {$tenant->name} di unit {$lockedUnit->name} dibuat.",
                $propertyId,
                $tenancy,
                ['unit_id' => $lockedUnit->id, 'tenant_id' => $tenant->id, 'start_date' => $start->toDateString(), 'invoice_id' => $firstInvoice->id],
                $request->user(),
            );

            return $tenancy;
        });

        return redirect()
            ->route('manage.tenancies.show', $tenancy)
            ->with('success', 'Kontrak berhasil dibuat dan tagihan pertama telah diterbitkan.');
    }

    public function show(Request $request, Tenancy $tenancy): Response
    {
        $this->access->authorize($request->user(), $tenancy->property_id);

        $tenancy->load([
            'property',
            'unit',
            'tenant.user',
            'depositSettler',
            'booking',
            'invoices' => fn ($query) => $query->orderBy('period_start'),
            'invoices.payments',
        ]);

        $tenant = $tenancy->tenant;

        return Inertia::render('Manage/Tenancies/Show', [
            'tenancy' => [
                ...$this->row($tenancy, $request),
                'unit_id' => $tenancy->unit_id,
                'tenant_id' => $tenancy->tenant_id,
                'start_date' => $tenancy->start_date->toDateString(),
                'end_date' => $tenancy->end_date?->toDateString(),
                'due_day' => $tenancy->due_day,
                'rent_amount' => (float) $tenancy->rent_amount,
                'deposit_amount' => (float) $tenancy->deposit_amount,
                'deposit_deduction_amount' => (float) $tenancy->deposit_deduction_amount,
                'deposit_refund_amount' => (float) $tenancy->deposit_refund_amount,
                'deposit_note' => $tenancy->deposit_note,
                'deposit_settled_at' => $tenancy->deposit_settled_at?->format('Y-m-d H:i'),
                'deposit_settled_by_name' => $tenancy->depositSettler?->name,
                'billing_cycle' => $tenancy->billing_cycle,
                'billing_cycle_label' => $tenancy->cycleLabel(),
                'notes' => $tenancy->notes,
                'ended_at' => $tenancy->ended_at?->format('Y-m-d H:i'),
                'booking_code' => $tenancy->booking?->booking_code,
                'tenant' => [
                    'id' => $tenant->id,
                    'name' => $tenant->name,
                    'email' => $tenant->email,
                    'phone' => $tenant->phone,
                    'id_number' => $tenant->id_number,
                    'has_portal' => $tenant->user_id !== null,
                    'portal_active' => (bool) $tenant->user?->is_active,
                    'whatsapp_url' => wa_link($tenant->phone, "Halo {$tenant->name}, kami dari pengelola {$tenancy->property?->name}."),
                ],
                'invoices' => $tenancy->invoices->map(fn ($invoice): array => [
                    'id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'period_start' => $invoice->period_start->toDateString(),
                    'period_end' => $invoice->period_end->toDateString(),
                    'due_date' => $invoice->due_date->toDateString(),
                    'amount' => (float) $invoice->amount,
                    'paid' => $invoice->paidAmount(),
                    'remaining' => $invoice->remainingAmount(),
                    'status' => $invoice->status,
                    'status_label' => $invoice->statusLabel(),
                    'status_color' => $invoice->statusColor(),
                    'overdue' => $invoice->isOverdue(),
                ])->all(),
            ],
            'canManage' => $request->user()->hasPermissionOn($tenancy->property_id, Permissions::TENANCIES_MANAGE),
            'canSettleDeposit' => $request->user()->hasPermissionOn($tenancy->property_id, Permissions::TENANCIES_MANAGE)
                && $tenancy->status !== Tenancy::STATUS_ACTIVE
                && $tenancy->hasDeposit()
                && ! $tenancy->depositSettled(),
            'canInvoices' => $request->user()->hasPermissionOn($tenancy->property_id, Permissions::INVOICES_MANAGE),
            'canPaymentsRecord' => $request->user()->hasPermissionOn($tenancy->property_id, Permissions::PAYMENTS_RECORD),
        ]);
    }

    public function end(Request $request, Tenancy $tenancy): RedirectResponse
    {
        $this->access->authorize($request->user(), $tenancy->property_id, Permissions::TENANCIES_MANAGE);

        $validated = $request->validate([
            'end_date' => ['nullable', 'date'],
        ]);

        $endDate = isset($validated['end_date']) && $validated['end_date']
            ? Carbon::parse($validated['end_date'])
            : today();

        $this->billing->endTenancy($tenancy, $request->user(), $endDate);

        return redirect()
            ->route('manage.tenancies.show', $tenancy)
            ->with('success', 'Kontrak telah diakhiri per '.$endDate->format('d/m/Y').'.');
    }

    public function settleDeposit(Request $request, Tenancy $tenancy): RedirectResponse
    {
        $this->access->authorize($request->user(), $tenancy->property_id, Permissions::TENANCIES_MANAGE);

        $validated = $request->validate([
            'deposit_deduction_amount' => ['required', 'numeric', 'min:0'],
            'deposit_note' => ['nullable', 'string', 'max:500'],
        ], [
            'deposit_deduction_amount.required' => 'Nominal potongan deposit wajib diisi (isi 0 bila tidak ada potongan).',
        ]);

        $this->billing->settleDeposit(
            $tenancy,
            $request->user(),
            (float) $validated['deposit_deduction_amount'],
            $validated['deposit_note'] ?? null,
        );

        return redirect()
            ->route('manage.tenancies.show', $tenancy)
            ->with('success', 'Deposit kontrak berhasil diselesaikan.');
    }

    /**
     * @return list<int>
     */
    private function viewPropertyIds(Request $request): array
    {
        $user = $request->user();

        return array_values(array_filter(
            $user->accessiblePropertyIds(),
            fn (int $id): bool => $user->hasPermissionOn($id, Permissions::TENANCIES_MANAGE)
                || $user->hasPermissionOn($id, Permissions::TENANTS_MANAGE)
                || $user->hasPermissionOn($id, Permissions::INVOICES_MANAGE),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Tenancy $tenancy, Request $request): array
    {
        $totalBilled = (float) $tenancy->invoices->where('status', '!=', 'cancelled')->sum('amount');
        $totalPaid = (float) $tenancy->invoices->where('status', '!=', 'cancelled')->sum(fn ($invoice): float => $invoice->paidAmount());
        $occupied = $tenancy->isCurrentlyOccupied();

        return [
            'id' => $tenancy->id,
            'property_id' => $tenancy->property_id,
            'property' => $tenancy->property?->name,
            'unit' => $tenancy->unit?->name,
            'tenant' => $tenancy->tenant?->name,
            'tenant_phone' => $tenancy->tenant?->phone,
            'start_date' => $tenancy->start_date->toDateString(),
            'end_date' => $tenancy->end_date?->toDateString(),
            'rent_amount' => (float) $tenancy->rent_amount,
            'billing_cycle' => $tenancy->billing_cycle,
            'billing_cycle_label' => $tenancy->cycleLabel(),
            'status' => $tenancy->status,
            'status_label' => $tenancy->statusLabel(),
            'occupied' => $occupied,
            'total_billed' => $totalBilled,
            'total_paid' => $totalPaid,
            'outstanding' => max(0, $totalBilled - $totalPaid),
            'can_manage' => $request->user()->hasPermissionOn($tenancy->property_id, Permissions::TENANCIES_MANAGE),
        ];
    }

    /**
     * @param  list<int>  $propertyIds
     * @return list<array<string, mixed>>
     */
    private function properties(array $propertyIds): array
    {
        return Property::query()
            ->whereIn('id', $propertyIds)
            ->orderBy('name')
            ->get(['id', 'name', 'city'])
            ->map(fn (Property $property): array => [
                'id' => $property->id,
                'name' => $property->name,
                'city' => $property->city,
            ])
            ->all();
    }

    /**
     * @param  list<int>  $propertyIds
     * @return array<string, mixed>
     */
    private function formOptions(array $propertyIds): array
    {
        $units = Unit::query()
            ->whereIn('property_id', $propertyIds)
            ->orderBy('name')
            ->get(['id', 'property_id', 'name', 'price', 'billing_cycle', 'status']);

        $tenants = Tenant::query()
            ->where(function ($query) use ($propertyIds): void {
                $query->whereIn('property_id', $propertyIds)
                    ->orWhereHas('tenancies', fn ($inner) => $inner->whereIn('property_id', $propertyIds));
            })
            ->orderBy('name')
            ->get(['id', 'property_id', 'name', 'email', 'phone']);

        return [
            'units' => $units->map(fn (Unit $unit): array => [
                'id' => $unit->id,
                'property_id' => $unit->property_id,
                'name' => $unit->name,
                'price' => (float) $unit->price,
                'billing_cycle' => $unit->billing_cycle,
                'status' => $unit->status,
            ])->all(),
            'tenants' => $tenants->map(fn (Tenant $tenant): array => [
                'id' => $tenant->id,
                'property_id' => $tenant->property_id,
                'name' => $tenant->name,
                'email' => $tenant->email,
                'phone' => $tenant->phone,
            ])->all(),
        ];
    }
}
