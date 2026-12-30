<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Support\Permissions;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(
        private BillingService $billing,
        private AccessService $access,
    ) {}

    /**
     * @param  array{start_date: string, duration_count: int|string, guest_name: string, guest_email: string, guest_phone: string, notes?: ?string}  $data
     */
    public function createHold(Unit $unit, array $data): Booking
    {
        return DB::transaction(function () use ($unit, $data): Booking {
            $lockedUnit = Unit::query()->lockForUpdate()->findOrFail($unit->id);
            $property = Property::query()->findOrFail($lockedUnit->property_id);

            if ($lockedUnit->status !== Unit::STATUS_ACTIVE) {
                throw ValidationException::withMessages([
                    'unit_id' => 'Unit ini sedang tidak dapat dibooking.',
                ]);
            }

            if (! $property->is_published || ! $property->booking_enabled) {
                throw ValidationException::withMessages([
                    'unit_id' => 'Booking online untuk properti ini sedang tidak tersedia.',
                ]);
            }

            $start = Carbon::parse($data['start_date'])->startOfDay();

            if ($start->lt(today())) {
                throw ValidationException::withMessages([
                    'start_date' => 'Tanggal mulai tidak boleh di masa lalu.',
                ]);
            }

            $duration = (int) $data['duration_count'];
            $maxDuration = $lockedUnit->billing_cycle === 'yearly' ? 5 : 24;

            if ($duration < 1 || $duration > $maxDuration) {
                throw ValidationException::withMessages([
                    'duration_count' => "Durasi harus antara 1 sampai {$maxDuration} siklus.",
                ]);
            }

            $end = $this->calculateEndDate($start, $lockedUnit->billing_cycle, $duration);
            $this->assertUnitAvailable($lockedUnit, $start, $end);

            $rent = (float) $lockedUnit->price;
            $dp = $property->calculateDp($rent);

            do {
                $code = 'BK-'.now()->format('ymd').'-'.strtoupper(Str::random(4));
            } while (Booking::query()->where('booking_code', $code)->exists());

            $booking = Booking::create([
                'booking_code' => $code,
                'guest_token' => Str::random(64),
                'property_id' => $property->id,
                'unit_id' => $lockedUnit->id,
                'guest_name' => $data['guest_name'],
                'guest_email' => $data['guest_email'],
                'guest_phone' => $data['guest_phone'],
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'duration_count' => $duration,
                'billing_cycle' => $lockedUnit->billing_cycle,
                'rent_amount' => $rent,
                'total_rent' => $rent * $duration,
                'dp_amount' => $dp,
                'status' => Booking::STATUS_PENDING_PAYMENT,
                'expires_at' => now()->addMinutes(max(1, (int) $property->booking_hold_minutes)),
                'notes' => $data['notes'] ?? null,
            ]);

            $this->access->logActivity(
                'booking.created',
                "Booking {$booking->booking_code} dibuat untuk {$lockedUnit->name} ({$start->format('d/m/Y')} – {$end->format('d/m/Y')}).",
                $property->id,
                $booking,
                ['booking_code' => $booking->booking_code, 'unit_id' => $lockedUnit->id, 'start_date' => $start->toDateString(), 'end_date' => $end->toDateString()],
            );

            notify_staff(
                $property->id,
                Permissions::BOOKINGS_VIEW,
                "Booking baru: {$booking->booking_code}",
                [
                    "{$booking->guest_name} memesan {$lockedUnit->name} ({$start->format('d/m/Y')} – {$end->format('d/m/Y')}).",
                    'DP '.rupiah($booking->dp_amount).' menunggu pembayaran sebelum '.($booking->expires_at?->translatedFormat('d M Y H:i') ?? '-').'.',
                ],
                '/manage/booking',
            );

            return $booking->load(['property', 'unit']);
        });
    }

    public function assertUnitAvailable(
        Unit $unit,
        CarbonInterface $start,
        CarbonInterface $end,
        ?int $ignoreBookingId = null,
        ?int $ignoreTenancyId = null,
    ): void {
        $startDate = $start->toDateString();
        $endDate = $end->toDateString();

        $tenancyConflict = Tenancy::query()
            ->where('unit_id', $unit->id)
            ->where('status', Tenancy::STATUS_ACTIVE)
            ->when($ignoreTenancyId, fn ($query) => $query->where('id', '!=', $ignoreTenancyId))
            ->whereDate('start_date', '<=', $endDate)
            ->where(function ($query) use ($startDate): void {
                $query->whereNull('end_date')->orWhereDate('end_date', '>=', $startDate);
            })
            ->exists();

        if ($tenancyConflict) {
            throw ValidationException::withMessages([
                'start_date' => 'Unit sudah memiliki kontrak aktif pada rentang tanggal tersebut.',
            ]);
        }

        $bookingConflict = Booking::query()
            ->where('unit_id', $unit->id)
            ->holdingSlot()
            ->when($ignoreBookingId, fn ($query) => $query->where('id', '!=', $ignoreBookingId))
            ->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate)
            ->exists();

        if ($bookingConflict) {
            throw ValidationException::withMessages([
                'start_date' => 'Unit tidak tersedia pada rentang tanggal tersebut. Silakan pilih tanggal atau unit lain.',
            ]);
        }
    }

    public function guestSubmitPayment(Booking $booking, string $method, ?UploadedFile $proof = null, ?string $notes = null): Payment
    {
        $fresh = $booking->fresh();

        if ($fresh->status === Booking::STATUS_PENDING_PAYMENT && $fresh->expires_at !== null && $fresh->expires_at->isPast()) {
            $fresh->update(['status' => Booking::STATUS_EXPIRED]);

            throw ValidationException::withMessages([
                'payment' => 'Waktu pembayaran booking telah habis. Silakan buat booking baru.',
            ]);
        }

        return DB::transaction(function () use ($fresh, $method, $proof, $notes): Payment {
            $booking = Booking::query()->lockForUpdate()->findOrFail($fresh->id);

            if ($booking->status !== Booking::STATUS_PENDING_PAYMENT) {
                throw ValidationException::withMessages([
                    'payment' => 'Booking ini tidak sedang menunggu pembayaran.',
                ]);
            }

            if ($booking->hasPendingPayment()) {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran booking ini sedang menunggu verifikasi.',
                ]);
            }

            $proofPath = $proof?->store('payment-proofs', 'local');

            $payment = Payment::create([
                'property_id' => $booking->property_id,
                'booking_id' => $booking->id,
                'amount' => $booking->dp_amount,
                'method' => $method,
                'status' => Payment::STATUS_PENDING,
                'proof_path' => $proofPath,
                'paid_at' => now(),
                'notes' => $notes,
            ]);

            $booking->update([
                'status' => Booking::STATUS_WAITING_VERIFICATION,
                'expires_at' => null,
            ]);

            $this->access->logActivity(
                'booking.payment_submitted',
                "Bukti pembayaran DP booking {$booking->booking_code} diunggah.",
                $booking->property_id,
                $booking,
                ['payment_id' => $payment->id, 'amount' => (float) $booking->dp_amount],
            );

            notify_staff(
                $booking->property_id,
                Permissions::BOOKINGS_VERIFY,
                'Bukti DP booking menunggu verifikasi',
                [
                    "{$booking->guest_name} mengirim bukti pembayaran DP {$booking->booking_code} sebesar ".rupiah($booking->dp_amount).' via '.$payment->methodLabel().'.',
                    'Periksa bukti lalu verifikasi atau tolak di menu Booking.',
                ],
                '/manage/booking',
            );

            return $payment;
        });
    }

    public function cancelByGuest(Booking $booking): void
    {
        $booking = $booking->fresh();

        if ($booking->status !== Booking::STATUS_PENDING_PAYMENT) {
            throw ValidationException::withMessages([
                'booking' => 'Booking hanya dapat dibatalkan sebelum pembayaran dikirim.',
            ]);
        }

        $booking->update(['status' => Booking::STATUS_CANCELLED]);

        $this->access->logActivity(
            'booking.cancelled',
            "Booking {$booking->booking_code} dibatalkan oleh pengunjung.",
            $booking->property_id,
            $booking,
        );
    }

    public function cancelByStaff(Booking $booking, User $actor, ?string $reason = null): void
    {
        if ($booking->status === Booking::STATUS_CONVERTED) {
            throw ValidationException::withMessages([
                'booking' => 'Booking yang sudah dikonversi menjadi kontrak tidak dapat dibatalkan.',
            ]);
        }

        if (in_array($booking->status, [Booking::STATUS_CANCELLED, Booking::STATUS_REJECTED, Booking::STATUS_EXPIRED], true)) {
            throw ValidationException::withMessages([
                'booking' => 'Booking ini sudah tidak aktif.',
            ]);
        }

        DB::transaction(function () use ($booking, $actor, $reason): void {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            $booking->payments()
                ->where('status', Payment::STATUS_PENDING)
                ->update([
                    'status' => Payment::STATUS_REJECTED,
                    'verified_by' => $actor->id,
                    'verified_at' => now(),
                    'rejection_reason' => $reason ?: 'Booking dibatalkan oleh pengelola.',
                ]);

            $booking->update([
                'status' => Booking::STATUS_CANCELLED,
                'rejection_reason' => $reason,
            ]);

            $this->access->logActivity(
                'booking.cancelled',
                "Booking {$booking->booking_code} dibatalkan oleh pengelola.",
                $booking->property_id,
                $booking,
                ['reason' => $reason],
                $actor,
            );
        });

        notify_email(
            $booking->guest_email,
            "Booking {$booking->booking_code} dibatalkan",
            [
                "Booking Anda untuk {$booking->unit?->name} di {$booking->property?->name} telah dibatalkan.",
                $reason ? "Alasan: {$reason}" : '',
            ],
            null,
            null,
            'booking',
        );
    }

    public function convertToTenancy(Booking $booking, User $actor): Tenancy
    {
        return DB::transaction(function () use ($booking, $actor): Tenancy {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($booking->status !== Booking::STATUS_CONFIRMED) {
                throw ValidationException::withMessages([
                    'booking' => 'Hanya booking terkonfirmasi yang dapat dijadikan kontrak.',
                ]);
            }

            if ($booking->tenancy()->exists()) {
                throw ValidationException::withMessages([
                    'booking' => 'Booking ini sudah memiliki kontrak.',
                ]);
            }

            if ($booking->start_date->isAfter(today())) {
                throw ValidationException::withMessages([
                    'booking' => 'Check-in hanya dapat dilakukan pada atau setelah tanggal mulai booking ('.$booking->start_date->format('d/m/Y').').',
                ]);
            }

            $unit = Unit::query()->lockForUpdate()->findOrFail($booking->unit_id);

            $this->assertUnitAvailable(
                $unit,
                $booking->start_date,
                $booking->end_date,
                ignoreBookingId: $booking->id,
            );

            $tenant = null;

            if ($booking->guest_email) {
                $tenant = Tenant::query()
                    ->whereRaw('LOWER(email) = ?', [strtolower($booking->guest_email)])
                    ->first();
            }

            if (! $tenant) {
                $tenant = Tenant::create([
                    'property_id' => $booking->property_id,
                    'name' => $booking->guest_name,
                    'email' => $booking->guest_email,
                    'phone' => $booking->guest_phone,
                ]);
            }

            $tenancy = Tenancy::create([
                'property_id' => $booking->property_id,
                'unit_id' => $booking->unit_id,
                'tenant_id' => $tenant->id,
                'booking_id' => $booking->id,
                'start_date' => $booking->start_date->toDateString(),
                'end_date' => $booking->end_date->toDateString(),
                'rent_amount' => $booking->rent_amount,
                'billing_cycle' => $booking->billing_cycle,
                'due_day' => min(28, max(1, $booking->start_date->day)),
                'deposit_amount' => 0,
                'status' => Tenancy::STATUS_ACTIVE,
                'notes' => "Dibuat dari booking {$booking->booking_code}.",
            ]);

            $firstInvoice = $this->billing->createInvoiceForPeriod(
                $tenancy,
                $booking->start_date,
                $booking->start_date,
            );

            $booking->payments()
                ->where('status', Payment::STATUS_VERIFIED)
                ->whereNull('invoice_id')
                ->update(['invoice_id' => $firstInvoice->id]);

            $firstInvoice->recalculateStatus();

            $booking->update(['status' => Booking::STATUS_CONVERTED]);

            $this->access->logActivity(
                'booking.converted',
                "Booking {$booking->booking_code} dikonversi menjadi kontrak #{$tenancy->id}.",
                $booking->property_id,
                $tenancy,
                ['booking_id' => $booking->id, 'tenancy_id' => $tenancy->id, 'tenant_id' => $tenant->id],
                $actor,
            );

            $tenancy->load(['property', 'unit', 'tenant', 'booking', 'invoices.payments']);

            if ($tenant->email) {
                notify_email(
                    $tenant->email,
                    'Booking terkonfirmasi menjadi kontrak sewa',
                    [
                        "Check-in untuk {$unit->name} di {$tenancy->property?->name} telah dicatat.",
                        "Kontrak berlaku {$booking->start_date->format('d/m/Y')} s.d. {$booking->end_date->format('d/m/Y')}.",
                        'Sisa tagihan pertama dapat dilihat di portal penghuni.',
                    ],
                    null,
                    null,
                    'booking',
                );
            }

            return $tenancy;
        });
    }

    public function expirePending(): int
    {
        $bookings = Booking::query()
            ->where('status', Booking::STATUS_PENDING_PAYMENT)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get();

        foreach ($bookings as $booking) {
            $booking->update(['status' => Booking::STATUS_EXPIRED]);

            $this->access->logActivity(
                'booking.expired',
                "Booking {$booking->booking_code} kedaluwarsa karena melewati batas pembayaran.",
                $booking->property_id,
                $booking,
            );

            notify_email(
                $booking->guest_email,
                "Booking {$booking->booking_code} kedaluwarsa",
                [
                    'Batas waktu pembayaran DP telah terlewati sehingga slot dilepas.',
                    'Silakan buat booking baru jika masih membutuhkan unit ini.',
                ],
                null,
                null,
                'booking',
            );
        }

        return $bookings->count();
    }

    public function calculateEndDate(CarbonInterface $start, string $cycle, int $durationCount): Carbon
    {
        $cursor = Carbon::parse($start)->startOfDay();

        for ($i = 0; $i < $durationCount; $i++) {
            $cursor = $cycle === 'yearly'
                ? $cursor->addYearNoOverflow()
                : $cursor->addMonthNoOverflow();
        }

        return $cursor->subDay()->startOfDay();
    }
}
