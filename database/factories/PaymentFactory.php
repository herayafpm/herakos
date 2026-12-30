<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'booking_id' => null,
            'amount' => 1500000,
            'method' => Payment::METHOD_TRANSFER,
            'status' => Payment::STATUS_PENDING,
            'proof_path' => null,
            'paid_at' => now(),
            'verified_by' => null,
            'verified_at' => null,
            'rejection_reason' => null,
            'notes' => null,
            'recorded_by' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Payment $payment): void {
            if (! $payment->property_id) {
                $payment->property_id = $payment->invoice_id
                    ? Invoice::query()->whereKey($payment->invoice_id)->value('property_id')
                    : Booking::query()->whereKey($payment->booking_id)->value('property_id');
            }
        });
    }

    public function forBooking(Booking $booking): static
    {
        return $this->state(fn (array $attributes): array => [
            'invoice_id' => null,
            'booking_id' => $booking->id,
            'property_id' => $booking->property_id,
            'amount' => $booking->dp_amount,
        ]);
    }

    public function verified(?User $verifier = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Payment::STATUS_VERIFIED,
            'verified_by' => $verifier?->id,
            'verified_at' => now(),
        ]);
    }

    public function rejected(string $reason = 'Bukti pembayaran tidak valid.'): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Payment::STATUS_REJECTED,
            'verified_at' => now(),
            'rejection_reason' => $reason,
        ]);
    }

    public function qris(): static
    {
        return $this->state(fn (array $attributes): array => [
            'method' => Payment::METHOD_QRIS,
        ]);
    }
}
