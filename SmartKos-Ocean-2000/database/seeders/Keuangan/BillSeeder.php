<?php

namespace Database\Seeders\Keuangan;

use App\Models\Bill;
use App\Models\User;
use Illuminate\Database\Seeder;

class BillSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::query()->each(function (User $user): void {
            Bill::factory()->count(100)->create([
                'user_id' => $user->id,
            ]);
        });
    }
}
