<?php

namespace Database\Factories;

use App\Models\Ingredient;
use App\Models\ShoppingItem;
use App\Models\ShoppingList;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShoppingItem>
 */
class ShoppingItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shopping_list_id' => ShoppingList::factory(),
            'ingredient_id' => Ingredient::factory(),
            'item_name' => fake()->word(),
            'quantity' => fake()->numberBetween(1, 20),
            'unit' => fake()->randomElement(['gram', 'ml', 'buah', 'bungkus']),
            'estimated_price' => fake()->numberBetween(5_000, 200_000),
            'is_purchased' => fake()->boolean(35),
        ];
    }
}
