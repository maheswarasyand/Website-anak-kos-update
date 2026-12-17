<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $isRecurring = fake()->boolean(20);

        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->sentence(),
            'category' => fake()->randomElement(['Pribadi', 'Akademik', 'Pekerjaan', 'Rumah']),
            'priority' => fake()->randomElement(['low', 'medium', 'high']),
            'status' => fake()->randomElement(['pending', 'in_progress', 'completed']),
            'due_date' => fake()->dateTimeThisMonth(),
            'is_recurring' => $isRecurring,
            'recurrence_type' => $isRecurring ? fake()->randomElement(['daily', 'weekly', 'monthly']) : null,
        ];
    }
}
