<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\Unit;
use App\Models\User;
use App\Services\AccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SubscriptionController extends Controller
{
    public function __construct(private AccessService $access) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->isManager(), 403);

        $organization = $user->organization;

        $props = [
            'organization' => $organization ? $this->organizationPayload($organization) : null,
            'plans' => collect(Organization::PLANS)->map(fn (array $plan, string $key): array => [
                'value' => $key,
                'label' => $plan['label'],
                'price' => $plan['price'],
                'max_properties' => $plan['max_properties'],
                'max_units' => $plan['max_units'],
                'description' => $plan['description'],
            ])->values()->all(),
            'platformWhatsapp' => site_setting('owner_whatsapp'),
        ];

        if ($organization) {
            $requestedPlan = $organization->requested_plan ?: $organization->plan;
            $props['upgradeWhatsappUrl'] = wa_link(
                site_setting('owner_whatsapp'),
                "Halo, saya ingin mengaktifkan paket {$requestedPlan} untuk organisasi {$organization->name}.",
            );
        } else {
            $props['upgradeWhatsappUrl'] = null;
        }

        return Inertia::render('Manage/Subscription/Index', $props);
    }

    public function requestPlan(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isManager(), 403);

        $organization = $user->organization;

        if (! $organization) {
            return back()->with('error', 'Akun Anda belum terhubung ke organisasi.');
        }

        $validated = $request->validate([
            'plan' => ['required', Rule::in(array_keys(Organization::PLANS))],
        ]);

        $organization->update([
            'requested_plan' => $validated['plan'],
            'requested_at' => now(),
        ]);

        $this->access->logActivity(
            'organization.plan_requested',
            "Permintaan paket {$organization->planLabel()} → {$validated['plan']} dicatat untuk {$organization->name}.",
            null,
            $organization,
            ['plan' => $validated['plan']],
            $user,
        );

        return back()->with('success', 'Permintaan paket berhasil dicatat. Admin platform akan menghubungi Anda untuk aktivasi pembayaran.');
    }

    /**
     * @return array<string, mixed>
     */
    private function organizationPayload(Organization $organization): array
    {
        $properties = $organization->properties()->get(['id']);
        $propertyIds = $properties->pluck('id')->all();
        $endsAt = $organization->isOnTrial() ? $organization->trial_ends_at : $organization->subscription_ends_at;
        $daysLeft = $endsAt && $endsAt->isFuture() ? (int) ceil(now()->diffInDays($endsAt, false)) : 0;

        return [
            'id' => $organization->id,
            'name' => $organization->name,
            'slug' => $organization->slug,
            'plan' => $organization->plan,
            'plan_label' => $organization->planLabel(),
            'plan_price' => $organization->planPrice(),
            'subscription_status' => $organization->effectiveStatus(),
            'status_label' => $organization->statusLabel(),
            'status_color' => $organization->statusColor(),
            'is_active' => $organization->isActive(),
            'trial_ends_at' => $organization->trial_ends_at?->format('Y-m-d'),
            'subscription_ends_at' => $organization->subscription_ends_at?->format('Y-m-d'),
            'days_left' => $daysLeft,
            'requested_plan' => $organization->requested_plan,
            'requested_plan_label' => $organization->requested_plan ? (Organization::PLANS[$organization->requested_plan]['label'] ?? $organization->requested_plan) : null,
            'requested_at' => $organization->requested_at?->format('Y-m-d H:i'),
            'usage' => [
                'properties' => count($propertyIds),
                'max_properties' => $organization->maxProperties(),
                'units' => $organization->properties()->count() > 0
                    ? Unit::query()->whereIn('property_id', $propertyIds)->count()
                    : 0,
                'max_units' => $organization->maxUnits(),
                'staff' => $organization->users()->where('role', User::ROLE_STAFF)->count(),
            ],
        ];
    }
}
