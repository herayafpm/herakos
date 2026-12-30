<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_MAINTENANCE = 'maintenance';

    public const STATUS_INACTIVE = 'inactive';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'property_id',
        'name',
        'rental_type',
        'billing_cycle',
        'price',
        'deposit',
        'size_sqm',
        'capacity',
        'description',
        'status',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'deposit' => 'decimal:2',
            'capacity' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class, 'facility_unit');
    }

    public function tenancies(): HasMany
    {
        return $this->hasMany(Tenancy::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function activeTenancy(): ?Tenancy
    {
        return $this->tenancies()
            ->where('status', Tenancy::STATUS_ACTIVE)
            ->whereDate('start_date', '<=', today())
            ->where(function ($query): void {
                $query->whereNull('end_date')->orWhereDate('end_date', '>=', today());
            })
            ->latest('start_date')
            ->first();
    }

    public function occupiedNow(): bool
    {
        return $this->tenancies()
            ->where('status', Tenancy::STATUS_ACTIVE)
            ->whereDate('start_date', '<=', today())
            ->where(function ($query): void {
                $query->whereNull('end_date')->orWhereDate('end_date', '>=', today());
            })
            ->exists();
    }

    public function rentalTypeLabel(): string
    {
        return $this->rental_type === 'unit_utuh' ? 'Unit utuh' : 'Per kamar';
    }

    public function billingCycleLabel(): string
    {
        return $this->billing_cycle === 'yearly' ? 'Tahun' : 'Bulan';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => 'Aktif',
            self::STATUS_MAINTENANCE => 'Maintenance',
            self::STATUS_INACTIVE => 'Nonaktif',
            default => ucfirst((string) $this->status),
        };
    }
}
