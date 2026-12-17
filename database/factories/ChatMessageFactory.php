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
        $pairs = [
            ['user' => 'Rencana hari ini seperti apa?', 'ai' => 'Belum ada jadwal yang tercatat untuk hari ini. Kamu bisa menambahkannya dari menu Jadwal.'],
            ['user' => 'Sisa anggaranku berapa?', 'ai' => 'Sisa anggaran dapat dilihat pada ringkasan Anggaran berdasarkan pengeluaran bulan ini.'],
            ['user' => 'Ide makan murah dong', 'ai' => 'Coba nasi goreng telur atau tumis kangkung tempe. Bahan keduanya mudah didapat dan hemat.'],
        ];
        $pair = fake()->randomElement($pairs);
        $sender = fake()->randomElement(['user', 'ai']);

        return [
            'session_id' => ChatSession::factory(),
            'sender' => $sender,
            'message' => $sender === 'user' ? $pair['user'] : $pair['ai'],
            'created_at' => fake()->dateTimeThisMonth(),
        ];
    }
}
