<?php

namespace Database\Factories;

use App\Models\Ingredient;
use App\Models\Inventory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inventory>
 */
class InventoryFactory extends Factory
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
            'ingredient_id' => Ingredient::factory(),
            'quantity' => fake()->numberBetween(1, 100),
            'minimum_stock' => fake()->numberBetween(1, 10),
            'expiry_date' => fake()->optional()->dateTimeBetween('now', '+1 year'),
        ];
    }
}
