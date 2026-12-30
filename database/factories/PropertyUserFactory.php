<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\PropertyUser;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropertyUser>
 */
class PropertyUserFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'user_id' => User::factory()->staff(),
            'preset' => 'operations',
            'permissions' => null,
            'status' => 'active',
            'invited_by' => null,
        ];
    }

    public function preset(string $preset): static
    {
        return $this->state(fn (array $attributes): array => [
            'preset' => $preset,
            'permissions' => null,
        ]);
    }

    /**
     * @param  list<string>  $permissions
     */
    public function permissions(array $permissions): static
    {
        return $this->state(fn (array $attributes): array => [
            'permissions' => array_values(array_intersect($permissions, Permissions::ALL)),
        ]);
    }

    public function invited(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'invited',
        ]);
    }
}
