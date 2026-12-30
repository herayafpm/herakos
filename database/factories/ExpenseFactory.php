<?php

namespace Database\Factories;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'expense_category_id' => ExpenseCategory::factory(),
            'date' => today()->toDateString(),
            'amount' => 250000,
            'description' => fake()->sentence(),
            'receipt_path' => null,
            'recorded_by' => null,
        ];
    }
}
