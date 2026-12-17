<?php

namespace Database\Factories;

use App\Models\Budget;
use App\Models\Expense;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'budget_id' => Budget::factory(),
            'user_id' => fn (array $attributes): int => Budget::query()
                ->findOrFail($attributes['budget_id'])
                ->user_id,
            'category' => fake()->randomElement(['Makanan', 'Transportasi', 'Kebutuhan kos', 'Hiburan']),
            'description' => fake()->sentence(),
            'amount' => fake()->numberBetween(10_000, 500_000),
            'expense_date' => fake()->dateTimeThisMonth(),
        ];
    }
}
