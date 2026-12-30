<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenancy extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ENDED = 'ended';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'property_id',
        'unit_id',
        'tenant_id',
        'booking_id',
        'start_date',
        'end_date',
        'rent_amount',
        'billing_cycle',
        'due_day',
        'deposit_amount',
        'deposit_deduction_amount',
        'deposit_refund_amount',
        'deposit_note',
        'deposit_settled_at',
        'deposit_settled_by',
        'status',
        'notes',
        'ended_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'rent_amount' => 'decimal:2',
            'due_day' => 'integer',
            'deposit_amount' => 'decimal:2',
            'deposit_deduction_amount' => 'decimal:2',
            'deposit_refund_amount' => 'decimal:2',
            'deposit_settled_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->orderBy('period_start');
    }

    public function renewals(): HasMany
    {
        return $this->hasMany(TenancyRenewal::class)->latest();
    }

    public function depositSettler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deposit_settled_by');
    }

    public function hasDeposit(): bool
    {
        return (float) $this->deposit_amount > 0;
    }

    public function depositSettled(): bool
    {
        return $this->deposit_settled_at !== null;
    }

    public function isCurrentlyOccupied(): bool
    {
        if ($this->status !== self::STATUS_ACTIVE) {
            return false;
        }

        if ($this->start_date->isAfter(today())) {
            return false;
        }

        return $this->end_date === null || $this->end_date->isSameDay(today()) || $this->end_date->isAfter(today());
    }

    /**
     * End date (inclusive) of the billing period starting at the given date.
     */
    public function periodEndFrom(CarbonInterface $periodStart): CarbonInterface
    {
        return $this->billing_cycle === 'yearly'
            ? $periodStart->copy()->addYearNoOverflow()->subDay()
            : $periodStart->copy()->addMonthNoOverflow()->subDay();
    }

    public function nextPeriodStartFrom(CarbonInterface $periodStart): CarbonInterface
    {
        return $this->billing_cycle === 'yearly'
            ? $periodStart->copy()->addYearNoOverflow()
            : $periodStart->copy()->addMonthNoOverflow();
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => 'Aktif',
            self::STATUS_ENDED => 'Berakhir',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => ucfirst((string) $this->status),
        };
    }

    public function cycleLabel(): string
    {
        return $this->billing_cycle === 'yearly' ? 'Tahun' : 'Bulan';
    }
}
