<?php

namespace Database\Factories;

use App\Models\ChatMessage;
use App\Models\ChatSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChatMessage>
 */
class ChatMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'session_id' => ChatSession::factory(),
            'sender' => fake()->randomElement(['user', 'ai']),
            'message' => fake()->paragraph(),
            'created_at' => fake()->dateTimeThisMonth(),
        ];
    }
}
