<?php

namespace Database\Seeders\Produktivitas;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class TaskSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::query()->each(function (User $user): void {
            Task::factory()->count(100)->create([
                'user_id' => $user->id,
            ]);
        });
    }
}
