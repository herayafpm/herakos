<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'name' => 'Kamar '.strtoupper(Str::random(3)),
            'rental_type' => 'per_kamar',
            'billing_cycle' => 'monthly',
            'price' => 1500000,
            'deposit' => 500000,
            'size_sqm' => '12',
            'capacity' => 1,
            'description' => fake()->sentence(),
            'status' => Unit::STATUS_ACTIVE,
            'sort_order' => 0,
        ];
    }

    public function maintenance(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Unit::STATUS_MAINTENANCE,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Unit::STATUS_INACTIVE,
        ]);
    }

    public function yearly(): static
    {
        return $this->state(fn (array $attributes): array => [
            'billing_cycle' => 'yearly',
            'price' => 15000000,
            'deposit' => 2000000,
        ]);
    }

    public function wholeUnit(): static
    {
        return $this->state(fn (array $attributes): array => [
            'rental_type' => 'unit_utuh',
            'capacity' => 4,
        ]);
    }
}
