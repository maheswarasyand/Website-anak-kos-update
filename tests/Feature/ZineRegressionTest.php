<?php
namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\Budgets\BudgetForm;
use App\Livewire\Expenses\ExpenseForm;
use App\Models\{Bill,Budget,Expense,Task,User};
use App\Services\{BillService,TaskRecurrence};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ZineRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_quick_entry_dispatches_correct_form(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        Livewire::test(Dashboard::class)->call('openMoneyForm')->assertDispatched('budget-form-open');
        $budget = Budget::create(['user_id'=>$user->id,'month'=>now()->month,'year'=>now()->year,'total_budget'=>0]);
        Livewire::test(Dashboard::class)->call('openMoneyForm')->assertDispatched('expense-form-open', budgetId: $budget->id);
    }

    public function test_recurring_task_creates_one_future_occurrence_even_if_old_task_is_reopened(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-01-31 09:00:00'));
        $user = User::factory()->create();
        $task = Task::create(['user_id'=>$user->id,'title'=>'Bersihkan kamar','priority'=>'medium','status'=>'pending','is_recurring'=>true,'recurrence_type'=>'monthly','due_date'=>'2026-01-31 09:00:00']);
        $this->actingAs($user);
        Livewire::test(Dashboard::class)->call('completeTask',$task->id);
        $next = Task::where('user_id',$user->id)->where('id','!=',$task->id)->sole();
        $this->assertSame('2026-02-28',$next->due_date->toDateString());
        $service = app(TaskRecurrence::class);
        $service->save($task->fresh(),['status'=>'pending']);
        $service->save($task->fresh(),['status'=>'completed']);
        $this->assertSame(2,Task::where('user_id',$user->id)->count());
        $service->save($next,['status'=>'completed']);
        $this->assertDatabaseHas('tasks',['user_id'=>$user->id,'status'=>'pending','due_date'=>'2026-03-31 09:00:00']);
    }

    public function test_wrong_expense_period_is_rejected(): void
    {
        $user = User::factory()->create();
        $budget = Budget::create(['user_id'=>$user->id,'month'=>1,'year'=>2026,'total_budget'=>100000]);
        $this->actingAs($user);
        Livewire::test(ExpenseForm::class)->call('open',null,$budget->id)->set('expense_date','2026-02-01')->set('amount','10000')->call('save')->assertHasErrors('expense_date');
        $this->assertDatabaseCount('expenses',0);
    }

    public function test_new_budget_does_not_overwrite_existing_period(): void
    {
        $user = User::factory()->create();
        $budget = Budget::create(['user_id'=>$user->id,'month'=>now()->month,'year'=>now()->year,'total_budget'=>100000]);
        $this->actingAs($user);
        Livewire::test(BudgetForm::class)->call('open')->set('total_budget','200000')->call('save')->assertHasErrors('month');
        $this->assertEquals(100000,$budget->fresh()->total_budget);
    }

    public function test_stale_bill_payment_does_not_duplicate_expense(): void
    {
        $user = User::factory()->create();
        Budget::create(['user_id'=>$user->id,'month'=>now()->month,'year'=>now()->year,'total_budget'=>1000000]);
        $bill = Bill::create(['user_id'=>$user->id,'title'=>'Internet','category'=>'Internet','amount'=>150000,'due_date'=>today(),'status'=>'unpaid']);
        $stale = $bill->fresh();
        $service = app(BillService::class);
        $service->markPaid($bill);
        $this->assertNull($service->markPaid($stale)['expense']);
        $this->assertSame(1,Expense::where('user_id',$user->id)->count());
    }
}
