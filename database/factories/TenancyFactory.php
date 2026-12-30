<?php

namespace Database\Factories;

use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tenancy>
 */
class TenancyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_id' => Unit::factory(),
            'tenant_id' => Tenant::factory(),
            'property_id' => fn (array $attributes): int => (int) Unit::query()->whereKey($attributes['unit_id'])->value('property_id'),
            'booking_id' => null,
            'start_date' => today()->subMonths(2)->toDateString(),
            'end_date' => null,
            'rent_amount' => fn (array $attributes): float => (float) Unit::query()->whereKey($attributes['unit_id'])->value('price'),
            'billing_cycle' => fn (array $attributes): string => (string) Unit::query()->whereKey($attributes['unit_id'])->value('billing_cycle'),
            'due_day' => 5,
            'deposit_amount' => 0,
            'status' => Tenancy::STATUS_ACTIVE,
            'notes' => null,
            'ended_at' => null,
        ];
    }

    public function ended(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Tenancy::STATUS_ENDED,
            'end_date' => today()->subDay()->toDateString(),
            'ended_at' => now()->subDay(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Tenancy::STATUS_CANCELLED,
            'ended_at' => now(),
        ]);
    }
}
