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
        $recipes = [
            ['Nasi goreng telur', 'Nasi goreng cepat untuk makan malam dengan telur dan sayuran.', 'easy', 15, 12_000],
            ['Tumis kangkung tempe', 'Tumis kangkung pedas gurih dengan tempe sebagai sumber protein.', 'easy', 20, 14_000],
            ['Mie ayam sederhana', 'Mie gurih praktis dengan ayam cincang dan sayuran hijau.', 'medium', 25, 18_000],
            ['Soto ayam ekonomis', 'Soto ayam hangat dengan nasi, telur, dan pelengkap sederhana.', 'medium', 40, 22_000],
            ['Sayur bayam bening', 'Sayur bening bayam segar dengan jagung dan bumbu sederhana.', 'easy', 20, 10_000],
        ];

        $recipe = fake()->randomElement($recipes);

        return [
            'title' => $recipe[0].' '.fake()->unique()->numberBetween(1, 999),
            'description' => $recipe[1],
            'difficulty' => $recipe[2],
            'cooking_time' => $recipe[3],
            'estimated_cost' => $recipe[4],
            'instructions' => "1. Siapkan dan cuci semua bahan.\n2. Panaskan wajan atau panci.\n3. Masak bahan dengan api sedang hingga matang.\n4. Koreksi rasa dan sajikan hangat.",
            'image_url' => null,
        ];
    }
}
