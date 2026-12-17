<?php

namespace Database\Seeders\Keuangan;

use App\Models\Budget;
use App\Models\Expense;
use Illuminate\Database\Seeder;

class ExpenseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Budget::query()->each(function (Budget $budget): void {
            Expense::factory()->count(100)->create([
                'budget_id' => $budget->id,
                'user_id' => $budget->user_id,
            ]);
        });
    }
}
