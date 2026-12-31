<?php

namespace App\Models;

use App\Support\Permissions;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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

    public const ROLE_PLATFORM = 'platform';

    /**
     * Kategori notifikasi push yang dapat diatur pengguna.
     *
     * @var array<string, string>
     */
    public const PUSH_CATEGORIES = [
        'booking' => 'Booking & perpanjangan sewa',
        'payment' => 'Pembayaran & verifikasi',
        'invoice' => 'Tagihan & pengingat',
        'inquiry' => 'Pesan & prospek',
        'account' => 'Akun & keamanan',
        'general' => 'Pengumuman & informasi properti',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'is_platform_admin',
        'name',
        'email',
        'password',
        'role',
        'phone',
        'notification_preferences',
        'is_active',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notification_preferences' => 'array',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_last_step' => 'integer',
            'is_active' => 'boolean',
            'is_platform_admin' => 'boolean',
        ];
    }

    /**
     * @return array<string, bool>
     */
    public function pushPreferences(): array
    {
        $defaults = array_fill_keys(array_keys(self::PUSH_CATEGORIES), true);
        $saved = is_array($this->notification_preferences) ? $this->notification_preferences : [];

        return array_merge($defaults, array_intersect_key($saved, $defaults));
    }

    public function wantsPushFor(string $category): bool
    {
        if (! array_key_exists($category, self::PUSH_CATEGORIES)) {
            return true;
        }

        return (bool) ($this->pushPreferences()[$category] ?? true);
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function isPlatformAdmin(): bool
    {
        return $this->is_platform_admin || $this->role === self::ROLE_PLATFORM;
    }

    public function canUseTwoFactor(): bool
    {
        return $this->isManager() || $this->isStaff();
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null && filled($this->two_factor_secret);
    }

    public function hasPendingTwoFactorSetup(): bool
    {
        return $this->two_factor_confirmed_at === null && filled($this->two_factor_secret);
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
        if ($this->isPlatformAdmin()) {
            return 'Admin Platform';
        }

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
            return Property::query()
                ->when($this->organization_id !== null, fn ($query) => $query->where('organization_id', $this->organization_id))
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();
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
            if ($this->organization_id === null) {
                return true;
            }

            $organizationId = Property::query()->whereKey($propertyId)->value('organization_id');

            return (int) $organizationId === (int) $this->organization_id;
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
            return $this->canAccessProperty($property);
        }

        return in_array($permission, $this->permissionsFor($property), true);
    }
}
