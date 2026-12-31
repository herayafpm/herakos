<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Property extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'name',
        'slug',
        'type',
        'description',
        'address',
        'city',
        'province',
        'postal_code',
        'latitude',
        'longitude',
        'whatsapp',
        'cover_image',
        'is_published',
        'booking_enabled',
        'booking_hold_minutes',
        'dp_type',
        'dp_value',
        'late_fee_type',
        'late_fee_value',
        'late_fee_grace_days',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'booking_enabled' => 'boolean',
            'booking_hold_minutes' => 'integer',
            'dp_value' => 'decimal:2',
            'late_fee_value' => 'decimal:2',
            'late_fee_grace_days' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(PropertyPhoto::class)->orderBy('sort_order');
    }

    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class, 'facility_property');
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class)->orderBy('sort_order')->orderBy('name');
    }

    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'property_user')
            ->withPivot(['preset', 'permissions', 'status', 'invited_by'])
            ->withTimestamps();
    }

    public function staffAssignments(): HasMany
    {
        return $this->hasMany(PropertyUser::class);
    }

    public function qris(): HasOne
    {
        return $this->hasOne(PropertyQris::class);
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(BankAccount::class)->orderBy('sort_order')->orderBy('id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function tenancies(): HasMany
    {
        return $this->hasMany(Tenancy::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'kos' => 'Kos',
            'kontrakan' => 'Kontrakan',
            'campuran' => 'Kos & Kontrakan',
            default => ucfirst((string) $this->type),
        };
    }

    public function coverUrl(): ?string
    {
        return $this->cover_image ? Storage::disk('public')->url($this->cover_image) : null;
    }

    public function hasLateFee(): bool
    {
        return in_array($this->late_fee_type, ['fixed', 'percent'], true) && (float) $this->late_fee_value > 0;
    }

    public function lateFeeLabel(): string
    {
        if (! $this->hasLateFee()) {
            return 'Tanpa denda';
        }

        $fee = $this->late_fee_type === 'percent'
            ? rtrim(rtrim(number_format((float) $this->late_fee_value, 2, ',', '.'), '0'), ',').'% dari sewa'
            : rupiah((float) $this->late_fee_value);

        return $fee.($this->late_fee_grace_days > 0 ? ' setelah '.$this->late_fee_grace_days.' hari' : '');
    }

    public function calculateDp(float $firstPeriodRent): float
    {
        $value = (float) $this->dp_value;

        $raw = $this->dp_type === 'fixed'
            ? $value
            : $firstPeriodRent * $value / 100;

        return (float) max(1, min(round($raw), $firstPeriodRent));
    }

    /**
     * @return array<string, mixed>
     */
    public function toPublicCard(): array
    {
        $this->loadMissing(['facilities', 'units']);

        $activeUnits = $this->units->where('status', Unit::STATUS_ACTIVE)->values();
        $cheapest = $activeUnits->sortBy('price')->first();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'type' => $this->type,
            'type_label' => $this->typeLabel(),
            'city' => $this->city,
            'province' => $this->province,
            'address' => $this->address,
            'excerpt' => Str::limit(trim(strip_tags((string) $this->description)), 120),
            'cover_url' => $this->coverUrl(),
            'facilities' => $this->facilities->pluck('name')->take(4)->values()->all(),
            'units_count' => $activeUnits->count(),
            'min_price' => $cheapest ? (float) $cheapest->price : null,
            'price_cycle' => $cheapest?->billingCycleLabel(),
            'whatsapp' => $this->whatsapp,
        ];
    }
}
