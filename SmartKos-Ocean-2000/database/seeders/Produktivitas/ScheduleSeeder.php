<?php

namespace Database\Seeders\Produktivitas;

use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Seeder;

class ScheduleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::query()->each(function (User $user): void {
            Schedule::factory()->count(100)->create([
                'user_id' => $user->id,
            ]);
        });
    }
}
