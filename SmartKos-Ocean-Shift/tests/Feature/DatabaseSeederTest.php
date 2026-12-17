<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_requested_tables_with_consistent_expense_owners(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach ([
            'users',
            'budgets',
            'expenses',
            'bills',
            'tasks',
            'schedules',
            'reminders',
            'recipes',
            'ingredients',
            'meal_plans',
            'inventory',
            'shopping_lists',
            'shopping_items',
            'kos',
            'rooms',
            'chat_sessions',
            'chat_messages',
        ] as $table) {
            $this->assertGreaterThan(0, DB::table($table)->count(), "Expected {$table} to contain seeded records.");
        }

        $this->assertDatabaseHas('users', [
            'name' => 'Agus',
            'email' => 'Agus@gmail.com',
        ]);

        $mismatchedExpenseOwners = DB::table('expenses')
            ->join('budgets', 'expenses.budget_id', '=', 'budgets.id')
            ->whereColumn('expenses.user_id', '!=', 'budgets.user_id')
            ->count();

        $this->assertSame(0, $mismatchedExpenseOwners);
    }
}
