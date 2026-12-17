<?php

namespace Database\Factories;

use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Schedule>
 */
class ScheduleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startTime = fake()->dateTimeThisMonth();

        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->sentence(),
            'start_time' => $startTime,
            'end_time' => (clone $startTime)->modify('+'.fake()->numberBetween(30, 180).' minutes'),
            'category' => fake()->randomElement(['Kuliah', 'Kerja', 'Pribadi', 'Lainnya']),
        ];
    }
}
