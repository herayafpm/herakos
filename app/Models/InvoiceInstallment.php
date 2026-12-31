<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InvoiceInstallment extends Model
{
    use HasFactory;

    public const STATUS_PAID = 'paid';

    public const STATUS_PARTIAL = 'partial';

    public const STATUS_UNPAID = 'unpaid';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'invoice_id',
        'installment_no',
        'amount',
        'due_date',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'installment_no' => 'integer',
            'amount' => 'decimal:2',
            'due_date' => 'date',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'installment_id')->latest();
    }

    public function paidAmount(): float
    {
        if ($this->relationLoaded('payments')) {
            return (float) $this->payments->where('status', Payment::STATUS_VERIFIED)->sum('amount');
        }

        return (float) $this->payments()->where('status', Payment::STATUS_VERIFIED)->sum('amount');
    }

    public function remainingAmount(): float
    {
        return (float) max(0, (float) $this->amount - $this->paidAmount());
    }

    public function hasPendingPayment(): bool
    {
        if ($this->relationLoaded('payments')) {
            return $this->payments->contains('status', Payment::STATUS_PENDING);
        }

        return $this->payments()->where('status', Payment::STATUS_PENDING)->exists();
    }

    public function isOverdue(): bool
    {
        return $this->remainingAmount() > 0 && $this->due_date->lt(today());
    }

    public function status(): string
    {
        $paid = $this->paidAmount();
        $amount = (float) $this->amount;

        return match (true) {
            $amount > 0 && $paid >= $amount - 0.0001 => self::STATUS_PAID,
            $paid > 0 => self::STATUS_PARTIAL,
            default => self::STATUS_UNPAID,
        };
    }

    public function statusLabel(): string
    {
        if ($this->status() === self::STATUS_PAID) {
            return 'Lunas';
        }

        if ($this->isOverdue()) {
            return 'Terlambat';
        }

        return match ($this->status()) {
            self::STATUS_PARTIAL => 'Sebagian',
            default => 'Belum bayar',
        };
    }

    public function statusColor(): string
    {
        if ($this->status() === self::STATUS_PAID) {
            return 'emerald';
        }

        if ($this->isOverdue()) {
            return 'rose';
        }

        return $this->status() === self::STATUS_PARTIAL ? 'sky' : 'amber';
    }
}
