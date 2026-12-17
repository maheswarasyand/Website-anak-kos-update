<?php

namespace Tests\Feature;

use App\Livewire\Budgets\BudgetForm;
use App\Livewire\Expenses\ExpenseForm;
use App\Models\Budget;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RemixRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_expense_form_uses_selected_period_and_rejects_excessive_amount(): void
    {
        $user = User::factory()->create();
        $budget = Budget::create(['user_id'=>$user->id,'month'=>2,'year'=>2025,'total_budget'=>1000000]);
        $this->actingAs($user);
        Livewire::test(ExpenseForm::class)->call('open', null, $budget->id)
            ->assertSet('budget_id', $budget->id)->assertSet('expense_date', '2025-02-01')
            ->set('amount','10000000000')->call('save')->assertHasErrors('amount');
        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_other_users_budget_cannot_be_opened(): void
    {
        $budget = Budget::create(['user_id'=>User::factory()->create()->id,'month'=>2,'year'=>2025,'total_budget'=>1000000]);
        $this->actingAs(User::factory()->create());
        Livewire::test(ExpenseForm::class)->call('open', null, $budget->id)->assertStatus(404);
    }

    public function test_edit_cannot_duplicate_existing_budget_period(): void
    {
        $user = User::factory()->create();
        $first = Budget::create(['user_id'=>$user->id,'month'=>1,'year'=>2025,'total_budget'=>1000000]);
        Budget::create(['user_id'=>$user->id,'month'=>2,'year'=>2025,'total_budget'=>1000000]);
        $this->actingAs($user);
        Livewire::test(BudgetForm::class)->call('open',$first->id)->set('month',2)->call('save')->assertHasErrors('month');
        $this->assertSame(1, (int) $first->fresh()->month);
    }
    public function test_dashboard_can_complete_only_owned_reminders(): void
    {
        $user = User::factory()->create();
        $mine = \App\Models\Reminder::create(['user_id'=>$user->id,'title'=>'Jatuh tempo lama','reminder_time'=>now()->subDay(),'is_completed'=>false]);
        $other = \App\Models\Reminder::create(['user_id'=>User::factory()->create()->id,'title'=>'Pribadi','reminder_time'=>now()->addDay(),'is_completed'=>false]);
        $this->actingAs($user);
        Livewire::test(\App\Livewire\Dashboard::class)->assertSee('Jatuh tempo lama')->assertDontSee('Pribadi')->call('completeReminder',$mine->id)->assertDontSee('Jatuh tempo lama');
        $this->assertDatabaseHas('reminders',['id'=>$mine->id,'is_completed'=>true]);
        Livewire::test(\App\Livewire\Dashboard::class)->call('completeReminder',$other->id)->assertStatus(404);
        $this->assertDatabaseHas('reminders',['id'=>$other->id,'is_completed'=>false]);
    }
}
