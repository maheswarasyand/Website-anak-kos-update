<?php

namespace Database\Seeders\GayaHidup;

use App\Models\ShoppingList;
use App\Models\User;
use Illuminate\Database\Seeder;

class ShoppingListSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::query()->each(function (User $user): void {
            ShoppingList::factory()->count(100)->create([
                'user_id' => $user->id,
            ]);
        });
    }
}
