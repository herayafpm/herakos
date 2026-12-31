<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->numerify('Kos Contoh ###');

        return [
            'organization_id' => Organization::query()->orderBy('id')->value('id'),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'type' => 'kos',
            'description' => fake()->paragraph(),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'province' => 'Jawa Tengah',
            'postal_code' => '50'.fake()->numerify('###'),
            'latitude' => null,
            'longitude' => null,
            'whatsapp' => '0812'.fake()->numerify('########'),
            'cover_image' => null,
            'is_published' => true,
            'booking_enabled' => true,
            'booking_hold_minutes' => 60,
            'dp_type' => 'percent',
            'dp_value' => 20,
            'sort_order' => 0,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_published' => false,
        ]);
    }

    public function kontrakan(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => 'kontrakan',
            'dp_type' => 'fixed',
            'dp_value' => 1000000,
        ]);
    }

    public function withoutBooking(): static
    {
        return $this->state(fn (array $attributes): array => [
            'booking_enabled' => false,
        ]);
    }
}
