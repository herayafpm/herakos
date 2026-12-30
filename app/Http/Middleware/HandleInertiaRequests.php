<?php

namespace App\Http\Middleware;

use App\Models\Property;
use App\Models\Setting;
use App\Models\User;
use App\Services\WebPushService;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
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
            'notifications' => fn (): array => $this->notificationPayload($user),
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

    /**
     * @return array{unread_count: int, items: list<array<string, mixed>>}
     */
    private function notificationPayload(?User $user): array
    {
        if (! $user) {
            return ['unread_count' => 0, 'items' => [], 'push' => ['public_key' => null, 'enabled' => false]];
        }

        $items = $user->notifications()
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (DatabaseNotification $notification): array => [
                'id' => $notification->id,
                'title' => (string) ($notification->data['title'] ?? 'Notifikasi'),
                'body' => (string) ($notification->data['body'] ?? ''),
                'url' => $notification->data['url'] ?? null,
                'read_at' => $notification->read_at?->toIso8601String(),
                'created_at' => $notification->created_at?->toIso8601String(),
                'created_label' => $notification->created_at?->diffForHumans(),
            ])
            ->all();

        $push = app(WebPushService::class)->clientConfig();

        return [
            'unread_count' => $user->unreadNotifications()->count(),
            'items' => $items,
            'push' => [
                'public_key' => $push['public_key'],
                'enabled' => $push['enabled'],
            ],
        ];
    }
}
