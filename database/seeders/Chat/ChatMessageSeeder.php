<?php

namespace Database\Seeders\Chat;

use App\Models\ChatMessage;
use App\Models\ChatSession;
use Illuminate\Database\Seeder;

class ChatMessageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        ChatSession::query()->each(function (ChatSession $chatSession): void {
            ChatMessage::factory()->count(4)->create([
                'session_id' => $chatSession->id,
            ]);
        });
    }
}
