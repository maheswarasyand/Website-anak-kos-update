<?php

namespace Database\Seeders\Produktivitas;

use App\Models\Reminder;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReminderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::query()->each(function (User $user): void {
            Reminder::factory()->count(100)->create([
                'user_id' => $user->id,
            ]);
        });
    }
}
