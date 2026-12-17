<?php

namespace Database\Factories;

use App\Models\Budget;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Budget>
 */
class BudgetFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'month' => fake()->numberBetween(1, 12),
            'year' => (int) now()->format('Y'),
            'total_budget' => fake()->numberBetween(1_000_000, 10_000_000),
            'saving_target' => fake()->numberBetween(0, 3_000_000),
        ];
    }
}
