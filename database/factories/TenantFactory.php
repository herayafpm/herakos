<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'user_id' => null,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '0813'.fake()->numerify('########'),
            'id_number' => fake()->numerify('33##############'),
            'address' => fake()->address(),
            'emergency_name' => fake()->name(),
            'emergency_phone' => '0812'.fake()->numerify('########'),
            'notes' => null,
        ];
    }
}
