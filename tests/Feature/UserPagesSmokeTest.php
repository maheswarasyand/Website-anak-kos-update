<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Budget;
use App\Models\Expense;
use App\Models\Ingredient;
use App\Models\Inventory;
use App\Models\MealPlan;
use App\Models\Recipe;
use App\Models\Reminder;
use App\Models\Schedule;
use App\Models\ShoppingList;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\KosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Membuka setiap halaman pengguna dengan data nyata supaya error tampilan langsung ketahuan.
 */
class UserPagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_signed_in_page_renders_with_real_data(): void
    {
        $this->seed(KosSeeder::class);
        $user = User::factory()->create();
        $this->actingAs($user);

        $budget = Budget::query()->create(['user_id' => $user->id, 'month' => now()->month, 'year' => now()->year, 'total_budget' => 2000000, 'saving_target' => 200000]);
        $expense = new Expense;
        $expense->forceFill(['user_id' => $user->id, 'budget_id' => $budget->id, 'category' => 'Makan', 'description' => 'Bakso', 'amount' => 20000, 'expense_date' => now()->toDateString()])->save();
        Bill::query()->create(['user_id' => $user->id, 'title' => 'Sewa kos', 'category' => 'Sewa kos', 'amount' => 1000000, 'due_date' => now()->addDays(3), 'status' => 'unpaid']);
        Task::query()->create(['user_id' => $user->id, 'title' => 'Laporan', 'priority' => 'high', 'status' => 'pending', 'due_date' => now()->addDay()]);
        Schedule::query()->create(['user_id' => $user->id, 'title' => 'Kuliah', 'start_time' => now(), 'end_time' => now()->addHour()]);
        Reminder::query()->create(['user_id' => $user->id, 'title' => 'Bayar kos', 'reminder_time' => now()->addDay()]);
        ShoppingList::query()->create(['user_id' => $user->id, 'name' => 'Mingguan', 'status' => 'active']);

        $rice = Ingredient::query()->create(['name' => 'Beras', 'unit' => 'gram']);
        $recipe = Recipe::query()->create(['title' => 'Nasi', 'difficulty' => 'easy', 'cooking_time' => 10, 'estimated_cost' => 5000]);
        $recipe->recipeIngredients()->create(['ingredient_id' => $rice->id, 'quantity' => 100]);
        MealPlan::query()->create(['user_id' => $user->id, 'plan_date' => now()->toDateString(), 'slot' => 'sarapan', 'recipe_id' => $recipe->id]);
        $stock = new Inventory;
        $stock->forceFill(['user_id' => $user->id, 'ingredient_id' => $rice->id, 'quantity' => 500, 'minimum_stock' => 100])->save();

        foreach (['dashboard', 'rentals.index', 'budgets.index', 'expenses.index', 'bills.index', 'reports.index', 'meals.index', 'tasks.index', 'schedules.index', 'reminders.index', 'shopping.index', 'inventory.index', 'chat.index', 'rooms.index', 'profile.edit', 'recipes.index'] as $route) {
            $this->get(route($route))->assertOk();
        }

        $this->get(route('rooms.index', ['q' => 'joglo', 'harga' => 2000000, 'fasilitas' => ['ac'], 'urut' => 'termurah']))->assertOk()->assertSee('Kos Putri Mawar Joglo');
        $this->get(route('recipes.index', ['q' => 'Beras']))->assertOk()->assertSee('Nasi');
    }

    public function test_guests_can_open_the_public_recipe_page_and_are_sent_to_login_elsewhere(): void
    {
        $this->get(route('recipes.index'))->assertOk();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('rooms.index'))->assertOk();
        $this->get(route('rooms.demo'))->assertOk();
        $this->get(route('login'))->assertOk()->assertSee('SmartKos');
        $this->get(route('register'))->assertOk();
    }
}
