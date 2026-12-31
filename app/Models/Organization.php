<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    use HasFactory;

    public const STATUS_TRIAL = 'trial';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_SUSPENDED = 'suspended';

    /**
     * @var array<string, array{label: string, price: int, max_properties: int, max_units: int, description: string}>
     */
    public const PLANS = [
        'starter' => [
            'label' => 'Starter',
            'price' => 99000,
            'max_properties' => 2,
            'max_units' => 25,
            'description' => 'Untuk pemilik 1–2 properti kos atau kontrakan skala kecil.',
        ],
        'pro' => [
            'label' => 'Pro',
            'price' => 249000,
            'max_properties' => 10,
            'max_units' => 200,
            'description' => 'Untuk pengelola dengan beberapa properti dan staf operasional.',
        ],
        'business' => [
            'label' => 'Bisnis',
            'price' => 499000,
            'max_properties' => 50,
            'max_units' => 1000,
            'description' => 'Untuk pengelola profesional dengan banyak properti dan tim.',
        ],
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'owner_user_id',
        'plan',
        'subscription_status',
        'trial_ends_at',
        'subscription_ends_at',
        'requested_plan',
        'requested_at',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
            'subscription_ends_at' => 'datetime',
            'requested_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function isActive(): bool
    {
        if ($this->subscription_status === self::STATUS_SUSPENDED) {
            return false;
        }

        if ($this->subscription_status === self::STATUS_TRIAL) {
            return $this->trial_ends_at === null || $this->trial_ends_at->isFuture();
        }

        if ($this->subscription_status === self::STATUS_ACTIVE) {
            return $this->subscription_ends_at === null || $this->subscription_ends_at->isFuture();
        }

        return false;
    }

    public function isSuspended(): bool
    {
        return $this->subscription_status === self::STATUS_SUSPENDED;
    }

    public function isOnTrial(): bool
    {
        return $this->subscription_status === self::STATUS_TRIAL;
    }

    public function effectiveStatus(): string
    {
        if ($this->subscription_status === self::STATUS_TRIAL && $this->trial_ends_at && $this->trial_ends_at->isPast()) {
            return self::STATUS_EXPIRED;
        }

        if ($this->subscription_status === self::STATUS_ACTIVE && $this->subscription_ends_at && $this->subscription_ends_at->isPast()) {
            return self::STATUS_EXPIRED;
        }

        return $this->subscription_status;
    }

    public function statusLabel(): string
    {
        return match ($this->effectiveStatus()) {
            self::STATUS_TRIAL => 'Masa uji coba',
            self::STATUS_ACTIVE => 'Aktif',
            self::STATUS_SUSPENDED => 'Ditangguhkan',
            default => 'Kedaluwarsa',
        };
    }

    public function statusColor(): string
    {
        return match ($this->effectiveStatus()) {
            self::STATUS_TRIAL => 'sky',
            self::STATUS_ACTIVE => 'emerald',
            self::STATUS_SUSPENDED => 'rose',
            default => 'amber',
        };
    }

    public function planLabel(): string
    {
        return self::PLANS[$this->plan]['label'] ?? ucfirst((string) $this->plan);
    }

    public function planPrice(): int
    {
        return (int) (self::PLANS[$this->plan]['price'] ?? 0);
    }

    public function maxProperties(): int
    {
        return (int) (self::PLANS[$this->plan]['max_properties'] ?? 2);
    }

    public function maxUnits(): int
    {
        return (int) (self::PLANS[$this->plan]['max_units'] ?? 25);
    }

    /**
     * @return array<string, mixed>
     */
    public function toSummary(): array
    {
        $unitsCount = Unit::query()->whereIn('property_id', $this->properties()->pluck('id'))->count();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'owner' => $this->owner?->name,
            'owner_email' => $this->owner?->email,
            'plan' => $this->plan,
            'plan_label' => $this->planLabel(),
            'plan_price' => $this->planPrice(),
            'subscription_status' => $this->effectiveStatus(),
            'status_label' => $this->statusLabel(),
            'status_color' => $this->statusColor(),
            'trial_ends_at' => $this->trial_ends_at?->format('Y-m-d'),
            'subscription_ends_at' => $this->subscription_ends_at?->format('Y-m-d'),
            'requested_plan' => $this->requested_plan,
            'requested_plan_label' => $this->requested_plan ? (self::PLANS[$this->requested_plan]['label'] ?? $this->requested_plan) : null,
            'requested_at' => $this->requested_at?->format('Y-m-d H:i'),
            'notes' => $this->notes,
            'properties_count' => $this->properties()->count(),
            'units_count' => $unitsCount,
            'users_count' => $this->users()->count(),
            'created_at' => $this->created_at?->format('Y-m-d'),
        ];
    }
}
