<?php

namespace Database\Seeders\Keuangan;

use App\Models\Budget;
use App\Models\User;
use Illuminate\Database\Seeder;

class BudgetSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::query()->each(function (User $user): void {
            Budget::factory()->count(100)->create([
                'user_id' => $user->id,
            ]);
        });
    }
}
