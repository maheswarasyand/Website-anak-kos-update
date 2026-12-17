<?php

namespace Tests\Feature;

use App\Livewire\Budgets\BudgetForm;
use App\Livewire\Chat\ChatWindow;
use App\Livewire\Expenses\ExpenseForm;
use App\Livewire\Inventory\InventoryForm;
use App\Livewire\Reminders\ReminderForm;
use App\Livewire\Schedules\ScheduleCalendar;
use App\Livewire\Schedules\ScheduleForm;
use App\Livewire\Shopping\ShoppingItems;
use App\Livewire\Shopping\ShoppingLists;
use App\Livewire\Tasks\TaskForm;
use App\Models\Budget;
use App\Models\ChatSession;
use App\Models\Expense;
use App\Models\Ingredient;
use App\Models\Schedule;
use App\Models\ShoppingList;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LivewireWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_budget_and_expense_forms_persist_data_for_the_signed_in_user(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(BudgetForm::class)
            ->call('open')
            ->set('month', now()->month)
            ->set('year', now()->year)
            ->set('total_budget', '1.000.000')
            ->set('saving_target', '100.000')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('budget-saved');

        $budget = Budget::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('1000000.00', $budget->total_budget);
        $this->assertSame('100000.00', $budget->saving_target);

        Livewire::test(ExpenseForm::class)
            ->call('open')
            ->set('budget_id', $budget->id)
            ->set('category', 'Food')
            ->set('expense_date', now()->toDateString())
            ->set('amount', '25.000')
            ->set('description', 'Lunch')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('expense-saved');

        $this->assertDatabaseHas('expenses', [
            'user_id' => $user->id,
            'budget_id' => $budget->id,
            'description' => 'Lunch',
            'amount' => 25000,
        ]);

        $expense = Expense::query()->where('user_id', $user->id)->firstOrFail();

        Livewire::test(ExpenseForm::class)
            ->call('open', $expense->id)
            ->assertSet('amount', '25.000');

        $this->get(route('budgets.index'))->assertOk()->assertSee('Anggaran bulanan');
        $this->get(route('expenses.index'))->assertOk()->assertSee('Riwayat Pengeluaran');
    }

    public function test_task_schedule_and_reminder_forms_create_user_owned_records(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(TaskForm::class)
            ->call('open')
            ->set('title', 'Clean the kitchen')
            ->set('priority', 'high')
            ->set('due_date', '2026-10-10T10:00')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(ScheduleForm::class)
            ->call('open')
            ->set('title', 'Grocery shopping')
            ->set('start_time', now()->startOfWeek(Carbon::MONDAY)->addDay()->setTime(10, 0)->format('Y-m-d\TH:i'))
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(ReminderForm::class)
            ->call('open')
            ->set('title', 'Pay electricity bill')
            ->set('reminder_time', '2026-10-11T18:00')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('tasks', [
            'user_id' => $user->id,
            'title' => 'Clean the kitchen',
            'priority' => 'high',
        ]);
        $this->assertDatabaseHas('schedules', [
            'user_id' => $user->id,
            'title' => 'Grocery shopping',
            'end_time' => null,
        ]);
        $this->assertDatabaseHas('reminders', [
            'user_id' => $user->id,
            'title' => 'Pay electricity bill',
        ]);

        $schedule = Schedule::query()->where('user_id', $user->id)->firstOrFail();
        Livewire::test(ScheduleCalendar::class)
            ->assertSee('Grocery shopping')
            ->call('openEdit', $schedule->id)
            ->assertDispatched('schedule-form-open');

        $this->get(route('tasks.index'))->assertOk()->assertSee('Clean the kitchen');
        $this->get(route('schedules.index'))->assertOk()->assertSee('Kalender mingguan');
        $this->get(route('reminders.index'))->assertOk()->assertSee('Pay electricity bill');
    }

    public function test_inventory_and_shopping_components_persist_owned_stock_and_list_items(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $ingredient = Ingredient::query()->create([
            'name' => 'Rice',
            'unit' => 'kg',
        ]);

        Livewire::test(InventoryForm::class)
            ->call('open')
            ->set('ingredient_id', $ingredient->id)
            ->set('quantity', 2)
            ->set('minimum_stock', 1)
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(InventoryForm::class)
            ->call('open')
            ->set('addingIngredient', true)
            ->set('new_ingredient_name', 'Cooking oil')
            ->set('new_ingredient_unit', 'bottle')
            ->set('quantity', 1)
            ->set('minimum_stock', 1)
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(ShoppingLists::class)
            ->set('name', 'Weekly groceries')
            ->call('createList')
            ->assertHasNoErrors();
        $list = ShoppingList::query()->where('user_id', $user->id)->firstOrFail();

        Livewire::test(ShoppingItems::class, ['listId' => $list->id])
            ->call('openCreate')
            ->set('ingredient_id', $ingredient->id)
            ->set('quantity', 2)
            ->set('estimated_price', 30000)
            ->call('saveItem')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('inventory', [
            'user_id' => $user->id,
            'ingredient_id' => $ingredient->id,
            'quantity' => 2,
            'expiry_date' => null,
        ]);
        $this->assertDatabaseHas('ingredients', [
            'name' => 'Cooking oil',
            'unit' => 'bottle',
        ]);
        $this->assertDatabaseHas('shopping_items', [
            'shopping_list_id' => $list->id,
            'ingredient_id' => $ingredient->id,
            'item_name' => 'Rice',
            'estimated_price' => 30000,
        ]);

        $this->get(route('inventory.index'))->assertOk()->assertSee('Rice');
        $this->get(route('shopping.index'))->assertOk()->assertSee('Weekly groceries');
    }

    public function test_chat_messages_are_saved_to_the_signed_in_users_session(): void
    {
        $user = User::factory()->create();
        $session = ChatSession::query()->create([
            'user_id' => $user->id,
            'title' => 'New conversation',
        ]);
        $this->actingAs($user);

        Livewire::test(ChatWindow::class)
            ->set('message', 'Suggest a low-cost meal')
            ->call('sendMessage')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('chat_messages', [
            'session_id' => $session->id,
            'sender' => 'user',
            'message' => 'Suggest a low-cost meal',
        ]);

        $this->get(route('chat.index'))->assertOk()->assertSee('Suggest a low-cost meal');
        $this->get(route('dashboard'))->assertOk()->assertSee($user->name);
    }

    public function test_sidebar_account_links_to_the_signed_in_users_profile(): void
    {
        $user = User::factory()->create(['name' => 'Admin Kos']);
        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('profile.edit'), false)
            ->assertSee('Buka profil Admin Kos')
            ->assertSee(route('logout'), false);

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Profil akun');
    }
}
