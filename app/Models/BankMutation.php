<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankMutation extends Model
{
    use HasFactory;

    public const STATUS_UNMATCHED = 'unmatched';

    public const STATUS_MATCHED = 'matched';

    public const STATUS_IGNORED = 'ignored';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'property_id',
        'mutation_date',
        'amount',
        'bank_name',
        'method',
        'description',
        'reference',
        'raw_hash',
        'status',
        'matched_invoice_id',
        'matched_payment_id',
        'matched_by',
        'matched_at',
        'note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mutation_date' => 'date',
            'amount' => 'decimal:2',
            'matched_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'matched_invoice_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'matched_payment_id');
    }

    public function matcher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'matched_by');
    }

    public function isUnmatched(): bool
    {
        return $this->status === self::STATUS_UNMATCHED;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_MATCHED => 'Tercocokkan',
            self::STATUS_IGNORED => 'Diabaikan',
            default => 'Belum cocok',
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            self::STATUS_MATCHED => 'emerald',
            self::STATUS_IGNORED => 'slate',
            default => 'amber',
        };
    }

    public function methodLabel(): string
    {
        return match ($this->method) {
            Payment::METHOD_QRIS => 'QRIS',
            Payment::METHOD_CASH => 'Tunai',
            default => 'Transfer bank',
        };
    }
}
