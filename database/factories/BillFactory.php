<?php

namespace Database\Factories;

use App\Models\Bill;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bill>
 */
class BillFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $dueDate = fake()->dateTimeThisMonth();
        $status = fake()->randomElement(['unpaid', 'paid']);

        return [
            'user_id' => User::factory(),
            'title' => fake()->randomElement(['Sewa kos', 'Tagihan listrik', 'Tagihan air', 'Internet']),
            'category' => fake()->randomElement(Bill::CATEGORIES),
            'amount' => fake()->numberBetween(50_000, 2_500_000),
            'due_date' => $dueDate,
            'due_day' => (int) $dueDate->format('j'),
            'status' => $status,
            'paid_at' => $status === 'paid' ? fake()->dateTimeThisMonth() : null,
            'is_recurring' => fake()->boolean(),
            'notes' => fake()->optional()->sentence(),
            'last_reminded_on' => null,
        ];
    }
}
