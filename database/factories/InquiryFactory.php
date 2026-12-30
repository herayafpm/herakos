<?php

namespace Database\Factories;

use App\Models\Inquiry;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inquiry>
 */
class InquiryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'unit_id' => null,
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => '0812'.fake()->numerify('########'),
            'message' => fake()->sentence(12),
            'status' => 'new',
        ];
    }
}
