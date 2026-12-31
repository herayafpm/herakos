<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Services\AccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(private AccessService $access) {}

    public function index(Request $request): Response
    {
        $organizations = Organization::query()->with('owner')->orderByDesc('created_at')->orderByDesc('id')->get();

        return Inertia::render('Platform/Index', [
            'organizations' => $organizations->map(fn (Organization $organization): array => [
                ...$organization->toSummary(),
                'plan_limits' => [
                    'max_properties' => $organization->maxProperties(),
                    'max_units' => $organization->maxUnits(),
                ],
            ])->all(),
            'summary' => [
                'total' => $organizations->count(),
                'active' => $organizations->filter(fn (Organization $org): bool => $org->effectiveStatus() === Organization::STATUS_ACTIVE)->count(),
                'trial' => $organizations->filter(fn (Organization $org): bool => $org->effectiveStatus() === Organization::STATUS_TRIAL)->count(),
                'expired' => $organizations->filter(fn (Organization $org): bool => $org->effectiveStatus() === Organization::STATUS_EXPIRED)->count(),
                'suspended' => $organizations->filter(fn (Organization $org): bool => $org->effectiveStatus() === Organization::STATUS_SUSPENDED)->count(),
                'requested' => $organizations->whereNotNull('requested_plan')->count(),
            ],
            'plans' => collect(Organization::PLANS)->map(fn (array $plan, string $key): array => [
                'value' => $key,
                'label' => $plan['label'],
                'price' => $plan['price'],
                'max_properties' => $plan['max_properties'],
                'max_units' => $plan['max_units'],
                'description' => $plan['description'],
            ])->values()->all(),
        ]);
    }

    public function updateOrganization(Request $request, Organization $organization): RedirectResponse
    {
        $validated = $request->validate([
            'plan' => ['required', Rule::in(array_keys(Organization::PLANS))],
            'subscription_status' => ['required', Rule::in([
                Organization::STATUS_TRIAL,
                Organization::STATUS_ACTIVE,
                Organization::STATUS_EXPIRED,
                Organization::STATUS_SUSPENDED,
            ])],
            'trial_ends_at' => ['nullable', 'date'],
            'subscription_ends_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'fulfill_request' => ['sometimes', 'boolean'],
        ]);

        $organization->update([
            'plan' => $validated['plan'],
            'subscription_status' => $validated['subscription_status'],
            'trial_ends_at' => $validated['trial_ends_at'] ?? null,
            'subscription_ends_at' => $validated['subscription_ends_at'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'requested_plan' => $request->boolean('fulfill_request') ? null : $organization->requested_plan,
            'requested_at' => $request->boolean('fulfill_request') ? null : $organization->requested_at,
        ]);

        $this->access->logActivity(
            'platform.organization_updated',
            "Organisasi {$organization->name} diperbarui: paket {$organization->planLabel()}, status {$organization->statusLabel()}.",
            null,
            $organization,
            ['organization_id' => $organization->id, 'plan' => $organization->plan, 'subscription_status' => $organization->subscription_status],
            $request->user(),
        );

        return back()->with('success', "Organisasi {$organization->name} berhasil diperbarui.");
    }
}
