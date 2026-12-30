<?php

namespace App\Models;

use App\Support\Permissions;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_MANAGER = 'manager';

    public const ROLE_STAFF = 'staff';

    public const ROLE_TENANT = 'tenant';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'is_active',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function tenant(): HasOne
    {
        return $this->hasOne(Tenant::class);
    }

    public function staffProperties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class, 'property_user')
            ->withPivot(['preset', 'permissions', 'status', 'invited_by'])
            ->withTimestamps();
    }

    public function propertyAssignments(): HasMany
    {
        return $this->hasMany(PropertyUser::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    public function isManager(): bool
    {
        return $this->role === self::ROLE_MANAGER;
    }

    public function isStaff(): bool
    {
        return $this->role === self::ROLE_STAFF;
    }

    public function isTenant(): bool
    {
        return $this->role === self::ROLE_TENANT;
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_MANAGER => 'Manager',
            self::ROLE_STAFF => 'Staf',
            self::ROLE_TENANT => 'Penghuni',
            default => ucfirst((string) $this->role),
        };
    }

    /**
     * @return list<int>
     */
    public function accessiblePropertyIds(): array
    {
        if ($this->isManager()) {
            return Property::query()->pluck('id')->map(fn ($id): int => (int) $id)->all();
        }

        if (! $this->isStaff() || ! $this->is_active) {
            return [];
        }

        return $this->propertyAssignments()
            ->where('status', 'active')
            ->pluck('property_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    public function canAccessProperty(Property|int $property): bool
    {
        $propertyId = $property instanceof Property ? $property->id : $property;

        if ($this->isManager()) {
            return true;
        }

        return in_array($propertyId, $this->accessiblePropertyIds(), true);
    }

    public function assignmentFor(Property|int $property): ?PropertyUser
    {
        $propertyId = $property instanceof Property ? $property->id : $property;

        return $this->propertyAssignments()
            ->where('property_id', $propertyId)
            ->where('status', 'active')
            ->first();
    }

    /**
     * @return list<string>
     */
    public function permissionsFor(Property|int $property): array
    {
        if ($this->isManager()) {
            return Permissions::ALL;
        }

        if (! $this->isStaff() || ! $this->is_active) {
            return [];
        }

        $assignment = $this->assignmentFor($property);

        if (! $assignment) {
            return [];
        }

        $permissions = is_array($assignment->permissions)
            ? $assignment->permissions
            : Permissions::forPreset($assignment->preset);

        return array_values(array_intersect($permissions, Permissions::ALL));
    }

    public function hasPermissionOn(Property|int $property, string $permission): bool
    {
        if ($this->isManager()) {
            return true;
        }

        return in_array($permission, $this->permissionsFor($property), true);
    }
}
