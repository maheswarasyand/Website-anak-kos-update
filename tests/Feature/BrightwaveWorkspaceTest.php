<?php
namespace Tests\Feature;
use App\Models\{Kos, Room, Rental, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class BrightwaveWorkspaceTest extends TestCase
{
    use RefreshDatabase;
    public function test_dashboard_shows_owned_housing_and_not_the_public_catalog(): void
    {
        $tenant = User::factory()->create();
        $other = User::factory()->create();
        foreach ([[$tenant,'Kos milik saya'],[$other,'Kos pengguna lain']] as [$user,$name]) {
            $room = Room::factory()->for(Kos::factory())->create();
            $rental = Rental::create(['user_id'=>$user->id,'room_id'=>$room->id,'kos_name'=>$name,'room_name'=>'Kamar 101','monthly_price'=>1250000,'move_in'=>today(),'status'=>'active']);
            $rental->invoices()->create(['period'=>today()->startOfMonth(),'due_date'=>today()->addDays(5),'amount'=>1250000,'status'=>'unpaid']);
        }
        $this->actingAs($tenant)->get(route('dashboard'))->assertOk()->assertSee('Kos milik saya')->assertSee('Rp 1.250.000')->assertDontSee('Kos pengguna lain')->assertDontSee(route('rooms.index'), false)->assertDontSee(route('rooms.demo'), false);
    }
    public function test_public_catalog_stays_outside_the_resident_workspace_after_login(): void
    {
        $this->actingAs(User::factory()->create())->get(route('rooms.index'))->assertOk()->assertSee('sk-public-explorer', false)->assertDontSee('id="sk-sidebar"', false);
    }
    public function test_new_user_can_use_dashboard_without_a_rental_or_budget(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk()->assertSee('Belum ada sewa')->assertSee('Buat anggaran');
    }
}
