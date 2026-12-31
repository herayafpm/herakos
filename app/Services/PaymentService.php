<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Support\Permissions;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(private AccessService $access) {}

    public function submitInvoicePayment(
        Invoice $invoice,
        string $method,
        UploadedFile $proof,
        ?string $notes = null,
        ?User $actor = null,
        ?int $installmentId = null,
    ): Payment {
        return DB::transaction(function () use ($invoice, $method, $proof, $notes, $actor, $installmentId): Payment {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->status === Invoice::STATUS_CANCELLED) {
                throw ValidationException::withMessages(['payment' => 'Tagihan ini sudah dibatalkan.']);
            }

            if ($invoice->status === Invoice::STATUS_PAID) {
                throw ValidationException::withMessages(['payment' => 'Tagihan ini sudah lunas.']);
            }

            $hasPlan = $invoice->installments()->exists();
            $installment = null;

            if ($hasPlan) {
                if (! $installmentId) {
                    throw ValidationException::withMessages(['installment_id' => 'Pilih cicilan yang ingin dibayar.']);
                }

                $installment = $invoice->installments()->with('payments')->find($installmentId);

                if (! $installment) {
                    throw ValidationException::withMessages(['installment_id' => 'Cicilan tidak ditemukan pada tagihan ini.']);
                }

                if ($installment->remainingAmount() <= 0) {
                    throw ValidationException::withMessages(['installment_id' => 'Cicilan ini sudah lunas.']);
                }

                if ($installment->hasPendingPayment()) {
                    throw ValidationException::withMessages(['installment_id' => 'Masih ada pembayaran yang menunggu verifikasi untuk cicilan ini.']);
                }

                $remaining = $installment->remainingAmount();
            } else {
                if ($invoice->hasPendingPayment()) {
                    throw ValidationException::withMessages(['payment' => 'Masih ada pembayaran yang menunggu verifikasi untuk tagihan ini.']);
                }

                $remaining = $invoice->remainingAmount();
            }

            if ($remaining <= 0) {
                throw ValidationException::withMessages(['payment' => 'Tidak ada sisa tagihan yang perlu dibayar.']);
            }

            $proofPath = $proof->store('payment-proofs', 'local');

            $payment = Payment::create([
                'property_id' => $invoice->property_id,
                'invoice_id' => $invoice->id,
                'installment_id' => $installment?->id,
                'amount' => $remaining,
                'method' => $method,
                'status' => Payment::STATUS_PENDING,
                'proof_path' => $proofPath,
                'paid_at' => now(),
                'notes' => $notes,
                'recorded_by' => $actor?->id,
            ]);

            $installmentLabel = $installment ? " cicilan ke-{$installment->installment_no}" : '';

            $this->access->logActivity(
                'payment.submitted',
                "Bukti pembayaran{$installmentLabel} untuk tagihan {$invoice->invoice_number} diunggah.",
                $invoice->property_id,
                $payment,
                ['invoice_id' => $invoice->id, 'installment_id' => $installment?->id, 'amount' => $remaining, 'method' => $method],
                $actor,
            );

            $invoice->loadMissing(['tenancy.tenant', 'property']);
            $tenantName = $invoice->tenancy?->tenant?->name ?? 'Penghuni';

            notify_staff(
                $invoice->property_id,
                Permissions::PAYMENTS_VERIFY,
                'Bukti pembayaran menunggu verifikasi',
                [
                    "{$tenantName} mengirim bukti pembayaran{$installmentLabel} tagihan {$invoice->invoice_number} sebesar ".rupiah($remaining).' via '.$payment->methodLabel().'.',
                    'Periksa bukti dan verifikasi di menu Pembayaran.',
                ],
                '/manage/pembayaran',
            );

            return $payment;
        });
    }

    /**
     * @param  array{amount: float|int|string, method: string, paid_at?: ?string, notes?: ?string, proof?: ?UploadedFile, installment_id?: ?int}  $data
     */
    public function recordManualInvoicePayment(Invoice $invoice, array $data, User $actor): Payment
    {
        return DB::transaction(function () use ($invoice, $data, $actor): Payment {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->status === Invoice::STATUS_CANCELLED) {
                throw ValidationException::withMessages(['amount' => 'Tagihan ini sudah dibatalkan.']);
            }

            $installment = null;

            if ($invoice->installments()->exists()) {
                $installments = $invoice->installments()->with('payments')->get();
                $installmentId = isset($data['installment_id']) && $data['installment_id'] ? (int) $data['installment_id'] : null;

                $installment = $installmentId
                    ? $installments->firstWhere('id', $installmentId)
                    : $installments->first(fn ($item): bool => $item->remainingAmount() > 0);

                if (! $installment) {
                    throw ValidationException::withMessages(['installment_id' => 'Pilih cicilan yang valid untuk tagihan ini.']);
                }

                if ($installment->remainingAmount() <= 0) {
                    throw ValidationException::withMessages(['installment_id' => 'Cicilan ini sudah lunas.']);
                }

                $remaining = $installment->remainingAmount();
            } else {
                $remaining = $invoice->remainingAmount();
            }

            $amount = (float) $data['amount'];

            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Nominal pembayaran harus lebih dari 0.']);
            }

            if ($amount > $remaining + 0.0001) {
                throw ValidationException::withMessages(['amount' => 'Nominal melebihi sisa '.($installment ? 'cicilan' : 'tagihan').' (Rp '.number_format($remaining, 0, ',', '.').').']);
            }

            $proofPath = isset($data['proof']) && $data['proof'] instanceof UploadedFile
                ? $data['proof']->store('payment-proofs', 'local')
                : null;

            $payment = Payment::create([
                'property_id' => $invoice->property_id,
                'invoice_id' => $invoice->id,
                'installment_id' => $installment?->id,
                'amount' => $amount,
                'method' => $data['method'],
                'status' => Payment::STATUS_VERIFIED,
                'proof_path' => $proofPath,
                'paid_at' => isset($data['paid_at']) && $data['paid_at'] ? Carbon::parse($data['paid_at']) : now(),
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $actor->id,
            ]);

            $invoice->recalculateStatus();

            $installmentLabel = $installment ? " (cicilan ke-{$installment->installment_no})" : '';

            $this->access->logActivity(
                'payment.recorded',
                'Pembayaran manual sebesar Rp '.number_format($amount, 0, ',', '.')." dicatat untuk tagihan {$invoice->invoice_number}{$installmentLabel}.",
                $invoice->property_id,
                $payment,
                ['invoice_id' => $invoice->id, 'installment_id' => $installment?->id, 'amount' => $amount, 'method' => $data['method']],
                $actor,
            );

            $this->notifyInvoiceVerified($invoice->fresh(['tenancy.tenant', 'property']), $payment);

            return $payment;
        });
    }

    public function verify(Payment $payment, User $verifier): void
    {
        $context = [];

        DB::transaction(function () use ($payment, $verifier, &$context): void {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->status !== Payment::STATUS_PENDING) {
                throw ValidationException::withMessages(['payment' => 'Pembayaran ini sudah diproses.']);
            }

            $invoice = null;
            $booking = null;

            if ($payment->invoice_id) {
                $invoice = Invoice::query()->lockForUpdate()->findOrFail($payment->invoice_id);

                if ($invoice->status === Invoice::STATUS_CANCELLED) {
                    throw ValidationException::withMessages(['payment' => 'Tagihan sudah dibatalkan.']);
                }
            }

            if ($payment->booking_id) {
                $booking = Booking::query()->lockForUpdate()->findOrFail($payment->booking_id);

                if ($booking->status !== Booking::STATUS_WAITING_VERIFICATION) {
                    throw ValidationException::withMessages(['payment' => 'Booking tidak sedang menunggu verifikasi.']);
                }
            }

            $payment->update([
                'status' => Payment::STATUS_VERIFIED,
                'verified_by' => $verifier->id,
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);

            if ($invoice) {
                $invoice->recalculateStatus();
            }

            if ($booking) {
                $booking->update([
                    'status' => Booking::STATUS_CONFIRMED,
                    'verified_by' => $verifier->id,
                    'verified_at' => now(),
                    'rejection_reason' => null,
                ]);
            }

            $this->access->logActivity(
                'payment.verified',
                'Pembayaran #'.$payment->id.' sebesar Rp '.number_format((float) $payment->amount, 0, ',', '.').' diverifikasi.',
                $payment->property_id,
                $payment,
                ['payment_id' => $payment->id, 'invoice_id' => $payment->invoice_id, 'booking_id' => $payment->booking_id],
                $verifier,
            );

            $context = ['invoice_id' => $payment->invoice_id, 'booking_id' => $payment->booking_id];
        });

        if ($context['invoice_id'] ?? null) {
            $invoice = Invoice::with(['tenancy.tenant', 'property'])->find($context['invoice_id']);

            if ($invoice) {
                $this->notifyInvoiceVerified($invoice, $payment->fresh());
            }
        }

        if ($context['booking_id'] ?? null) {
            $booking = Booking::with(['unit', 'property'])->find($context['booking_id']);

            if ($booking) {
                notify_email(
                    $booking->guest_email,
                    "Pembayaran DP booking {$booking->booking_code} terverifikasi",
                    [
                        "Booking {$booking->unit?->name} di {$booking->property?->name} telah terkonfirmasi.",
                        "Tanggal sewa: {$booking->start_date->format('d/m/Y')} – {$booking->end_date->format('d/m/Y')}.",
                        'Silakan datang pada tanggal check-in. Tunjukkan kode booking ini kepada pengelola.',
                    ],
                    route('public.booking.show', $booking->guest_token),
                    'Lihat detail booking',
                    'payment',
                );
            }
        }
    }

    public function reject(Payment $payment, User $verifier, string $reason): void
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['rejection_reason' => 'Alasan penolakan wajib diisi.']);
        }

        $context = [];

        DB::transaction(function () use ($payment, $verifier, $reason, &$context): void {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->status !== Payment::STATUS_PENDING) {
                throw ValidationException::withMessages(['payment' => 'Pembayaran ini sudah diproses.']);
            }

            $invoice = $payment->invoice_id ? Invoice::query()->find($payment->invoice_id) : null;
            $booking = $payment->booking_id ? Booking::query()->lockForUpdate()->find($payment->booking_id) : null;

            $payment->update([
                'status' => Payment::STATUS_REJECTED,
                'verified_by' => $verifier->id,
                'verified_at' => now(),
                'rejection_reason' => $reason,
            ]);

            if ($invoice) {
                $invoice->recalculateStatus();
            }

            if ($booking && $booking->status === Booking::STATUS_WAITING_VERIFICATION) {
                $booking->update([
                    'status' => Booking::STATUS_REJECTED,
                    'verified_by' => $verifier->id,
                    'verified_at' => now(),
                    'rejection_reason' => $reason,
                ]);
            }

            $this->access->logActivity(
                'payment.rejected',
                'Pembayaran #'.$payment->id.' ditolak: '.$reason,
                $payment->property_id,
                $payment,
                ['payment_id' => $payment->id, 'reason' => $reason, 'invoice_id' => $payment->invoice_id, 'booking_id' => $payment->booking_id],
                $verifier,
            );

            $context = ['invoice_id' => $payment->invoice_id, 'booking_id' => $payment->booking_id];
        });

        if ($context['invoice_id'] ?? null) {
            $invoice = Invoice::with(['tenancy.tenant', 'property'])->find($context['invoice_id']);

            if ($invoice?->tenancy?->tenant?->email) {
                notify_email(
                    $invoice->tenancy->tenant->email,
                    "Pembayaran tagihan {$invoice->invoice_number} ditolak",
                    [
                        "Pembayaran Anda untuk tagihan {$invoice->invoice_number} ({$invoice->property?->name}) ditolak.",
                        "Alasan: {$reason}",
                        'Silakan unggah ulang bukti pembayaran yang benar melalui portal penghuni.',
                    ],
                    route('portal.invoices.show', $invoice),
                    'Buka tagihan',
                    'payment',
                );
            }
        }

        if ($context['booking_id'] ?? null) {
            $booking = Booking::with(['unit', 'property'])->find($context['booking_id']);

            if ($booking) {
                notify_email(
                    $booking->guest_email,
                    "Pembayaran booking {$booking->booking_code} ditolak",
                    [
                        "Pembayaran DP untuk booking {$booking->booking_code} ({$booking->unit?->name}) ditolak.",
                        "Alasan: {$reason}",
                        'Slot telah dilepas. Silakan buat booking baru bila masih tersedia.',
                    ],
                    route('public.booking.show', $booking->guest_token),
                    'Lihat detail booking',
                    'payment',
                );
            }
        }
    }

    public function notifyInvoiceVerified(Invoice $invoice, ?Payment $payment): void
    {
        $email = $invoice->tenancy?->tenant?->email;

        if (! $email) {
            return;
        }

        $amount = $payment ? (float) $payment->amount : 0.0;
        $remaining = $invoice->remainingAmount();

        notify_email(
            $email,
            "Pembayaran tagihan {$invoice->invoice_number} terverifikasi",
            [
                'Pembayaran sebesar Rp '.number_format($amount, 0, ',', '.')." untuk tagihan {$invoice->invoice_number} ({$invoice->property?->name}) telah diverifikasi.",
                $remaining > 0
                    ? 'Sisa tagihan: Rp '.number_format($remaining, 0, ',', '.').'.'
                    : 'Tagihan telah lunas. Terima kasih.',
            ],
            route('portal.invoices.show', $invoice),
            'Lihat tagihan',
            'payment',
        );
    }
}
