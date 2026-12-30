<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    use HasFactory;

    public const STATUS_PENDING_PAYMENT = 'pending_payment';

    public const STATUS_WAITING_VERIFICATION = 'waiting_verification';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_CONVERTED = 'converted';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'booking_code',
        'guest_token',
        'property_id',
        'unit_id',
        'guest_name',
        'guest_email',
        'guest_phone',
        'start_date',
        'end_date',
        'duration_count',
        'billing_cycle',
        'rent_amount',
        'total_rent',
        'dp_amount',
        'status',
        'expires_at',
        'verified_by',
        'verified_at',
        'rejection_reason',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'duration_count' => 'integer',
            'rent_amount' => 'decimal:2',
            'total_rent' => 'decimal:2',
            'dp_amount' => 'decimal:2',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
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

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function tenancy(): HasOne
    {
        return $this->hasOne(Tenancy::class);
    }

    public function scopeHoldingSlot(Builder $query, ?CarbonInterface $now = null): Builder
    {
        $now ??= now();

        return $query->where(function (Builder $inner) use ($now): void {
            $inner->whereIn('status', [self::STATUS_WAITING_VERIFICATION, self::STATUS_CONFIRMED])
                ->orWhere(function (Builder $pending) use ($now): void {
                    $pending->where('status', self::STATUS_PENDING_PAYMENT)
                        ->where('expires_at', '>', $now);
                });
        });
    }

    public function verifiedDpAmount(): float
    {
        return (float) $this->payments()->where('status', Payment::STATUS_VERIFIED)->sum('amount');
    }

    public function hasPendingPayment(): bool
    {
        return $this->payments()->where('status', Payment::STATUS_PENDING)->exists();
    }

    public function pendingPayment(): ?Payment
    {
        return $this->payments()->where('status', Payment::STATUS_PENDING)->latest()->first();
    }

    public function isPendingExpired(): bool
    {
        return $this->status === self::STATUS_PENDING_PAYMENT
            && $this->expires_at !== null
            && $this->expires_at->isPast();
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING_PAYMENT => 'Menunggu pembayaran',
            self::STATUS_WAITING_VERIFICATION => 'Menunggu verifikasi',
            self::STATUS_CONFIRMED => 'Terkonfirmasi',
            self::STATUS_REJECTED => 'Ditolak',
            self::STATUS_EXPIRED => 'Kedaluwarsa',
            self::STATUS_CANCELLED => 'Dibatalkan',
            self::STATUS_CONVERTED => 'Dikonversi ke kontrak',
            default => ucfirst((string) $this->status),
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING_PAYMENT => 'amber',
            self::STATUS_WAITING_VERIFICATION => 'sky',
            self::STATUS_CONFIRMED => 'emerald',
            self::STATUS_CONVERTED => 'teal',
            self::STATUS_REJECTED, self::STATUS_EXPIRED => 'rose',
            default => 'slate',
        };
    }

    public function cycleLabel(): string
    {
        return $this->billing_cycle === 'yearly' ? 'Tahun' : 'Bulan';
    }
}
