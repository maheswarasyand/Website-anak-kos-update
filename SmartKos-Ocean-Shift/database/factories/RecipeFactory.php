<?php

namespace Database\Factories;

use App\Models\Recipe;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Recipe>
 */
class RecipeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->unique()->sentence(3),
            'description' => fake()->paragraph(),
            'difficulty' => fake()->randomElement(['easy', 'medium', 'hard']),
            'cooking_time' => fake()->numberBetween(10, 120),
            'estimated_cost' => fake()->numberBetween(10_000, 150_000),
            'instructions' => fake()->paragraphs(3, true),
            'image_url' => null,
        ];
    }
}
