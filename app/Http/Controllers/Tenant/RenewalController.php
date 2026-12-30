<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenancy;
use App\Models\TenancyRenewal;
use App\Models\Tenant;
use App\Services\RenewalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RenewalController extends Controller
{
    public function index(Request $request): Response
    {
        $tenant = $this->tenant($request);

        $tenancyIds = Tenancy::query()->where('tenant_id', $tenant->id)->pluck('id');

        $tenancies = Tenancy::query()
            ->with(['property', 'unit'])
            ->where('tenant_id', $tenant->id)
            ->where('status', Tenancy::STATUS_ACTIVE)
            ->orderBy('start_date')
            ->get()
            ->map(function (Tenancy $tenancy): array {
                $hasPending = TenancyRenewal::query()
                    ->where('tenancy_id', $tenancy->id)
                    ->where('status', TenancyRenewal::STATUS_PENDING)
                    ->exists();

                return [
                    'id' => $tenancy->id,
                    'property' => $tenancy->property?->name,
                    'unit' => $tenancy->unit?->name,
                    'start_date' => $tenancy->start_date->toDateString(),
                    'end_date' => $tenancy->end_date?->toDateString(),
                    'rent_amount' => (float) $tenancy->rent_amount,
                    'billing_cycle' => $tenancy->billing_cycle,
                    'cycle_label' => strtolower($tenancy->cycleLabel()),
                    'can_request' => $tenancy->end_date !== null && ! $hasPending,
                    'has_pending' => $hasPending,
                ];
            })
            ->values()
            ->all();

        $renewals = TenancyRenewal::query()
            ->with(['tenancy.property', 'tenancy.unit'])
            ->whereIn('tenancy_id', $tenancyIds)
            ->latest()
            ->limit(30)
            ->get()
            ->map(fn (TenancyRenewal $renewal): array => [
                'id' => $renewal->id,
                'property' => $renewal->tenancy?->property?->name,
                'unit' => $renewal->tenancy?->unit?->name,
                'duration_count' => $renewal->duration_count,
                'proposed_start_date' => $renewal->proposed_start_date->toDateString(),
                'proposed_end_date' => $renewal->proposed_end_date->toDateString(),
                'proposed_amount' => (float) $renewal->proposed_amount,
                'status' => $renewal->status,
                'status_label' => $renewal->statusLabel(),
                'status_color' => $renewal->statusColor(),
                'note' => $renewal->note,
                'review_note' => $renewal->review_note,
                'created_at' => $renewal->created_at?->format('Y-m-d H:i'),
                'reviewed_at' => $renewal->reviewed_at?->format('Y-m-d H:i'),
            ])
            ->all();

        return Inertia::render('Portal/Renewal', [
            'tenancies' => $tenancies,
            'renewals' => $renewals,
        ]);
    }

    public function store(Request $request, RenewalService $renewals): RedirectResponse
    {
        $tenant = $this->tenant($request);

        $validated = $request->validate([
            'tenancy_id' => ['required', 'integer'],
            'duration_count' => ['required', 'integer', 'min:1', 'max:24'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $tenancy = Tenancy::query()
            ->where('tenant_id', $tenant->id)
            ->findOrFail($validated['tenancy_id']);

        $renewals->request(
            $tenancy,
            $request->user(),
            (int) $validated['duration_count'],
            $validated['note'] ?? null,
        );

        return back()->with('success', 'Pengajuan perpanjangan sewa terkirim. Pengelola akan meninjau pengajuan Anda.');
    }

    private function tenant(Request $request): Tenant
    {
        $tenant = $request->user()->tenant;

        abort_if($tenant === null, 403, 'Akun Anda belum tertaut ke data penghuni. Hubungi pengelola properti.');

        return $tenant;
    }
}
