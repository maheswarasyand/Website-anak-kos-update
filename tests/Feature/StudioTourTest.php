<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\Rooms\KosExplorer;
use App\Models\{Budget, Expense, Kos, Rental, Room, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StudioTourTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_six_month_chart_includes_first_month_and_excludes_other_accounts(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-07-31 12:00:00'));
        $user = User::factory()->create();
        foreach ([$user, User::factory()->create()] as $owner) {
            $budget = Budget::create(['user_id'=>$owner->id,'month'=>2,'year'=>2026,'total_budget'=>1000000,'saving_target'=>0]);
            foreach ([20000, 30000] as $amount) {
                (new Expense)->forceFill(['user_id'=>$owner->id,'budget_id'=>$budget->id,'category'=>'Makan','amount'=>$amount,'expense_date'=>'2026-02-01'])->save();
            }
        }
        $this->actingAs($user);
        Livewire::test(Dashboard::class)->assertViewHas('chartData', fn ($chart) => count($chart) === 6 && (float) $chart[0]['value'] === 50000.0);
    }

    public function test_catalog_price_matches_room_filters(): void
    {
        $kos = Kos::factory()->create(['is_active'=>true]);
        Room::factory()->for($kos)->create(['floor'=>1,'slot'=>0,'status'=>'tersedia','price'=>800000,'facilities'=>['kasur']]);
        Room::factory()->for($kos)->create(['floor'=>1,'slot'=>1,'status'=>'tersedia','price'=>1200000,'facilities'=>['kasur','ac']]);
        Livewire::test(KosExplorer::class)->set('facilities',['ac'])->assertViewHas('results', fn ($results) => (int) $results->first()['min_price'] === 1200000);
    }

    public function test_rental_application_rejects_room_with_active_rental_even_if_status_is_stale(): void
    {
        $room = Room::factory()->for(Kos::factory()->state(['is_active'=>true]))->create(['status'=>'tersedia','price'=>1200000]);
        $owner = User::factory()->create();
        Rental::create(['user_id'=>$owner->id,'room_id'=>$room->id,'kos_name'=>$room->kos->name,'room_name'=>$room->name,'monthly_price'=>$room->price,'move_in'=>today(),'status'=>'active']);
        $this->actingAs(User::factory()->create())->post(route('rentals.store',$room),['move_in'=>today()->toDateString()])->assertSessionHasErrors('rental');
        $this->assertDatabaseCount('rentals',1);
    }
}
