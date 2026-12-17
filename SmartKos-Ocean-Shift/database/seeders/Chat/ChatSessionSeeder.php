<?php

namespace Database\Seeders\Chat;

use App\Models\ChatSession;
use App\Models\User;
use Illuminate\Database\Seeder;

class ChatSessionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::query()->each(function (User $user): void {
            ChatSession::factory()->count(2)->create([
                'user_id' => $user->id,
            ]);
        });
    }
}
