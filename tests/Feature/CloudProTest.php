<?php
namespace Tests\Feature;
use App\Livewire\Budgets\BudgetList;
use App\Livewire\Schedules\ScheduleCalendar;
use App\Models\{Budget, Expense, Schedule, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;
class CloudProTest extends TestCase
{
    use RefreshDatabase;
    public function test_calendar_navigation_keeps_today_agenda_and_does_not_leak_other_users(): void
    {
        $user = User::factory()->create(); $other = User::factory()->create();
        $this->actingAs($user);
        foreach ([[$user, 'Kegiatan hari ini', now()], [$user, 'Kegiatan minggu depan', now()->addWeek()], [$other, 'Agenda privat lain', now()->addWeek()]] as [$owner, $title, $date]) {
            Schedule::create(['user_id'=>$owner->id, 'title'=>$title, 'start_time'=>$date, 'end_time'=>$date->copy()->addHour()]);
        }
        Livewire::test(ScheduleCalendar::class)->assertSee('Kegiatan hari ini')->call('nextWeek')->assertSet('weekOffset',1)->assertSee('Kegiatan minggu depan')->assertSee('Kegiatan hari ini')->assertDontSee('Agenda privat lain')->call('thisWeek')->assertSet('weekOffset',0)->assertDontSee('Kegiatan minggu depan');
    }
    public function test_budget_totals_use_aggregate_and_only_owned_records(): void
    {
        $user=User::factory()->create(); $this->actingAs($user);
        foreach ([$user, User::factory()->create()] as $owner) {
            $budget=Budget::create(['user_id'=>$owner->id,'month'=>now()->month,'year'=>now()->year,'total_budget'=>2000000,'saving_target'=>0]);
            (new Expense)->forceFill(['user_id'=>$owner->id,'budget_id'=>$budget->id,'category'=>'Makan','amount'=>25000,'expense_date'=>today()])->save();
        }
        Livewire::test(BudgetList::class)->assertViewHas('spentAll',fn($n)=>(float)$n===25000.0)->assertViewHas('budgets',fn($b)=>$b->count()===1);
    }
}
