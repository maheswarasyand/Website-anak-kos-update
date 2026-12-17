<?php

namespace Database\Seeders;

use Database\Seeders\Chat\ChatMessageSeeder;
use Database\Seeders\Chat\ChatSessionSeeder;
use Database\Seeders\GayaHidup\IngredientSeeder;
use Database\Seeders\GayaHidup\InventorySeeder;
use Database\Seeders\GayaHidup\KosSeeder as GayaHidupKosSeeder;
use Database\Seeders\GayaHidup\MealPlanSeeder;
use Database\Seeders\GayaHidup\RecipeSeeder;
use Database\Seeders\GayaHidup\RoomSeeder;
use Database\Seeders\GayaHidup\ShoppingItemSeeder;
use Database\Seeders\GayaHidup\ShoppingListSeeder;
use Database\Seeders\Keuangan\BillSeeder;
use Database\Seeders\Keuangan\BudgetSeeder;
use Database\Seeders\Keuangan\ExpenseSeeder;
use Database\Seeders\Produktivitas\ReminderSeeder;
use Database\Seeders\Produktivitas\ScheduleSeeder;
use Database\Seeders\Produktivitas\TaskSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            RecipeSeeder::class,
            IngredientSeeder::class,
            ShoppingListSeeder::class,
            KosSeeder::class,
            GayaHidupKosSeeder::class,
            BudgetSeeder::class,
            ExpenseSeeder::class,
            BillSeeder::class,
            TaskSeeder::class,
            ScheduleSeeder::class,
            ReminderSeeder::class,
            InventorySeeder::class,
            ShoppingItemSeeder::class,
            MealPlanSeeder::class,
            RoomSeeder::class,
            ChatSessionSeeder::class,
            ChatMessageSeeder::class,
        ]);
    }
}
