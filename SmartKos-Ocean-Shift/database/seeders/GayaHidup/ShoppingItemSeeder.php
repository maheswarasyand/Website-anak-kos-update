<?php

namespace Database\Seeders\GayaHidup;

use App\Models\Ingredient;
use App\Models\ShoppingItem;
use App\Models\ShoppingList;
use Illuminate\Database\Seeder;

class ShoppingItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        ShoppingList::query()->each(function (ShoppingList $shoppingList): void {
            Ingredient::query()->inRandomOrder()->limit(4)->pluck('id')->each(
                function (int $ingredientId) use ($shoppingList): void {
                    ShoppingItem::factory()->create([
                        'shopping_list_id' => $shoppingList->id,
                        'ingredient_id' => $ingredientId,
                    ]);
                },
            );
        });
    }
}
