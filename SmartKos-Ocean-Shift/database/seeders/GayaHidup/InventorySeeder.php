<?php

namespace Database\Seeders\GayaHidup;

use App\Models\Ingredient;
use App\Models\Inventory;
use App\Models\User;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::query()->each(function (User $user): void {
            Ingredient::query()->inRandomOrder()->limit(5)->pluck('id')->each(
                function (int $ingredientId) use ($user): void {
                    Inventory::factory()->create([
                        'user_id' => $user->id,
                        'ingredient_id' => $ingredientId,
                    ]);
                },
            );
        });
    }
}
