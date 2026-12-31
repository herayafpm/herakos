<?php

namespace App\Services;

use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AccessService
{
    public function authorize(User $user, Property|int $property, ?string $permission = null): void
    {
        $propertyId = $property instanceof Property ? $property->id : $property;

        abort_unless($user->canAccessProperty($propertyId), 403, 'Anda tidak memiliki akses ke properti ini.');

        if ($permission !== null) {
            abort_unless($user->hasPermissionOn($propertyId, $permission), 403, 'Anda tidak memiliki izin untuk tindakan ini.');
        }
    }

    /**
     * @return Collection<int, Property>
     */
    public function properties(User $user): Collection
    {
        return Property::query()
            ->whereIn('id', $user->accessiblePropertyIds())
            ->orderBy('name')
            ->get();
    }

    /**
     * @return list<int>
     */
    public function propertyIds(User $user, ?int $filterPropertyId = null): array
    {
        $ids = $user->accessiblePropertyIds();

        if ($filterPropertyId !== null) {
            return in_array($filterPropertyId, $ids, true) ? [$filterPropertyId] : [];
        }

        return $ids;
    }

    public function logActivity(
        string $action,
        ?string $description = null,
        Property|int|null $property = null,
        ?object $subject = null,
        array $changes = [],
        ?User $user = null,
    ): void {
        $propertyId = $property instanceof Property ? $property->id : $property;
        $userId = $user?->id ?? (auth()->check() ? auth()->id() : null);
        $actor = $user ?? (auth()->check() ? auth()->user() : null);
        $organizationId = $propertyId ? Property::query()->whereKey($propertyId)->value('organization_id') : null;
        $organizationId ??= $actor?->organization_id;

        DB::table('activity_logs')->insert([
            'organization_id' => $organizationId,
            'user_id' => $userId,
            'property_id' => $propertyId,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject->id ?? null,
            'description' => $description,
            'changes' => $changes === [] ? null : json_encode($changes, JSON_UNESCAPED_UNICODE),
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
