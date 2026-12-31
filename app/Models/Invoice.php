<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory;

    public const STATUS_UNPAID = 'unpaid';

    public const STATUS_PARTIAL = 'partial';

    public const STATUS_PAID = 'paid';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'property_id',
        'tenancy_id',
        'invoice_number',
        'period_start',
        'period_end',
        'due_date',
        'amount',
        'late_fee_amount',
        'late_fee_applied_at',
        'status',
        'notes',
        'reminder_h3_at',
        'reminder_due_at',
        'reminder_overdue_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'due_date' => 'date',
            'amount' => 'decimal:2',
            'late_fee_amount' => 'decimal:2',
            'late_fee_applied_at' => 'datetime',
            'reminder_h3_at' => 'datetime',
            'reminder_due_at' => 'datetime',
            'reminder_overdue_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function tenancy(): BelongsTo
    {
        return $this->belongsTo(Tenancy::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest();
    }

    public function installments(): HasMany
    {
        return $this->hasMany(InvoiceInstallment::class)->orderBy('installment_no');
    }

    public function isInstallmentPlan(): bool
    {
        if ($this->relationLoaded('installments')) {
            return $this->installments->isNotEmpty();
        }

        return $this->installments()->exists();
    }

    public function baseAmount(): float
    {
        return (float) max(0, (float) $this->amount - (float) $this->late_fee_amount);
    }

    public function hasLateFee(): bool
    {
        return (float) $this->late_fee_amount > 0;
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
        if ($this->status === self::STATUS_CANCELLED) {
            return 0.0;
        }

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
        return in_array($this->status, [self::STATUS_UNPAID, self::STATUS_PARTIAL], true)
            && $this->due_date->lt(today());
    }

    public function recalculateStatus(): void
    {
        if ($this->status === self::STATUS_CANCELLED) {
            return;
        }

        $paid = (float) $this->payments()->where('status', Payment::STATUS_VERIFIED)->sum('amount');
        $amount = (float) $this->amount;

        $status = match (true) {
            $paid >= $amount - 0.0001 => self::STATUS_PAID,
            $paid > 0 => self::STATUS_PARTIAL,
            default => self::STATUS_UNPAID,
        };

        $this->forceFill(['status' => $status])->saveQuietly();
    }

    public function statusLabel(): string
    {
        if ($this->isOverdue()) {
            return 'Terlambat';
        }

        return match ($this->status) {
            self::STATUS_UNPAID => 'Belum bayar',
            self::STATUS_PARTIAL => 'Sebagian',
            self::STATUS_PAID => 'Lunas',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => ucfirst((string) $this->status),
        };
    }

    public function statusColor(): string
    {
        if ($this->isOverdue()) {
            return 'rose';
        }

        return match ($this->status) {
            self::STATUS_UNPAID => 'amber',
            self::STATUS_PARTIAL => 'sky',
            self::STATUS_PAID => 'emerald',
            default => 'slate',
        };
    }

    public function overdueBucket(): string
    {
        if (! $this->isOverdue()) {
            return 'Berjalan';
        }

        $days = (int) $this->due_date->diffInDays(today());

        return match (true) {
            $days <= 30 => '1–30 hari',
            $days <= 60 => '31–60 hari',
            default => '> 60 hari',
        };
    }

    /**
     * Tautan wa.me untuk mengingatkan penghuni tentang tagihan yang belum lunas.
     */
    public function whatsappReminderUrl(): ?string
    {
        if (in_array($this->status, [self::STATUS_PAID, self::STATUS_CANCELLED], true)) {
            return null;
        }

        $remaining = $this->remainingAmount();

        if ($remaining <= 0) {
            return null;
        }

        $this->loadMissing(['tenancy.tenant', 'tenancy.unit', 'property']);

        $tenant = $this->tenancy?->tenant;
        $phone = $tenant?->phone;

        if (! $tenant || ! $phone) {
            return null;
        }

        $siteName = site_setting('site_name', config('app.name'));
        $unitName = $this->tenancy?->unit?->name;
        $propertyName = $this->property?->name;
        $due = $this->due_date?->translatedFormat('d F Y');

        $lines = [
            "Halo {$tenant->name}, kami dari pengelola {$siteName}.",
            "Kami mengingatkan tagihan {$this->invoice_number}".($propertyName ? " untuk {$propertyName}" : '').($unitName ? " ({$unitName})" : '').'.',
            $this->isOverdue()
                ? 'Sisa tagihan sebesar '.rupiah($remaining)." telah melewati jatuh tempo ({$due})."
                : 'Sisa tagihan sebesar '.rupiah($remaining)." akan jatuh tempo pada {$due}.",
            'Pembayaran dapat dilakukan melalui QRIS atau transfer bank di portal penghuni. Jika sudah membayar, mohon abaikan pesan ini.',
            'Terima kasih.',
        ];

        return wa_link($phone, implode("\n", $lines));
    }
}
