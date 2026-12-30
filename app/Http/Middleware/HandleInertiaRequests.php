<?php

namespace App\Http\Middleware;

use App\Models\Property;
use App\Models\Setting;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $access = [
            'is_manager' => false,
            'is_staff' => false,
            'is_tenant' => false,
            'properties' => [],
            'permissions' => [],
            'finance_property_ids' => [],
        ];

        if ($user) {
            $isManager = $user->isManager();
            $isStaff = $user->isStaff();
            $propertyIds = $user->accessiblePropertyIds();
            $properties = Property::query()
                ->whereIn('id', $propertyIds)
                ->orderBy('name')
                ->get(['id', 'name', 'city', 'is_published']);

            $permissions = [];

            if ($isManager) {
                $permissions = Permissions::ALL;
            } elseif ($isStaff) {
                foreach ($propertyIds as $propertyId) {
                    $permissions = array_merge($permissions, $user->permissionsFor($propertyId));
                }
                $permissions = array_values(array_unique($permissions));
            }

            $financeIds = [];

            if ($isManager) {
                $financeIds = $propertyIds;
            } elseif ($isStaff) {
                foreach ($propertyIds as $propertyId) {
                    if ($user->hasPermissionOn($propertyId, Permissions::REPORTS_FINANCE)) {
                        $financeIds[] = $propertyId;
                    }
                }
            }

            $access = [
                'is_manager' => $isManager,
                'is_staff' => $isStaff,
                'is_tenant' => $user->isTenant(),
                'properties' => $properties->map(fn (Property $property): array => [
                    'id' => $property->id,
                    'name' => $property->name,
                    'city' => $property->city,
                    'is_published' => $property->is_published,
                ])->all(),
                'permissions' => array_values(array_unique($permissions)),
                'finance_property_ids' => $financeIds,
            ];
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => $user->role,
                    'role_label' => $user->roleLabel(),
                ] : null,
            ],
            'access' => $access,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'invite_url' => fn () => $request->session()->get('invite_url'),
            ],
            'site' => [
                'name' => Setting::get('site_name', config('app.name')),
                'tagline' => Setting::get('site_tagline', 'Kos & kontrakan nyaman, pengelolaan rapi.'),
                'whatsapp' => Setting::get('owner_whatsapp'),
            ],
        ];
    }
}
