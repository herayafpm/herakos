<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Unit;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_code' => 'BK-'.now()->format('ymd').'-'.strtoupper(Str::random(4)),
            'guest_token' => Str::random(64),
            'unit_id' => Unit::factory(),
            'property_id' => fn (array $attributes): int => (int) Unit::query()->whereKey($attributes['unit_id'])->value('property_id'),
            'guest_name' => fake()->name(),
            'guest_email' => fake()->unique()->safeEmail(),
            'guest_phone' => '0857'.fake()->numerify('########'),
            'start_date' => today()->addDays(3)->toDateString(),
            'duration_count' => 1,
            'billing_cycle' => fn (array $attributes): string => (string) Unit::query()->whereKey($attributes['unit_id'])->value('billing_cycle'),
            'end_date' => function (array $attributes): string {
                $cursor = Carbon::parse($attributes['start_date'])->startOfDay();

                for ($i = 0; $i < (int) $attributes['duration_count']; $i++) {
                    $cursor = $attributes['billing_cycle'] === 'yearly'
                        ? $cursor->addYearNoOverflow()
                        : $cursor->addMonthNoOverflow();
                }

                return $cursor->subDay()->toDateString();
            },
            'rent_amount' => fn (array $attributes): float => (float) Unit::query()->whereKey($attributes['unit_id'])->value('price'),
            'total_rent' => fn (array $attributes): float => (float) $attributes['rent_amount'] * (int) $attributes['duration_count'],
            'dp_amount' => fn (array $attributes): float => round((float) $attributes['rent_amount'] * 0.2),
            'status' => Booking::STATUS_PENDING_PAYMENT,
            'expires_at' => now()->addHour(),
            'verified_by' => null,
            'verified_at' => null,
            'rejection_reason' => null,
            'notes' => null,
        ];
    }

    public function waitingVerification(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Booking::STATUS_WAITING_VERIFICATION,
            'expires_at' => null,
        ]);
    }

    public function confirmed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Booking::STATUS_CONFIRMED,
            'expires_at' => null,
            'verified_at' => now(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Booking::STATUS_EXPIRED,
            'expires_at' => now()->subMinutes(5),
        ]);
    }
}
