<?php
namespace Tests\Feature;
use App\Models\{Kos, Room, Rental, RentalInvoice, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalWorkspaceTest extends TestCase
{
    use RefreshDatabase;
    private function room(): Room
    {
        return Room::factory()->for(Kos::factory()->state(['is_active'=>true,'slug'=>'fixture-kos']))->create(['status'=>'tersedia','price'=>1250000]);
    }
    private function admin(): User { $user=User::factory()->create(); $user->forceFill(['is_admin'=>true])->save(); return $user; }
    public function test_full_workflow_and_access_control(): void
    {
        $room=$this->room(); $tenant=User::factory()->create(); $other=User::factory()->create(); $admin=$this->admin();
        $this->get(route('rentals.create',$room))->assertRedirect(route('login'));
        $this->actingAs($tenant)->post(route('rentals.store',$room),['move_in'=>today()->addDay()->toDateString(),'monthly_price'=>1])->assertRedirect(route('rentals.index'));
        $rental=Rental::sole(); $this->assertSame(1250000,$rental->monthly_price); $this->assertSame('pending',$rental->status);
        $this->post(route('rentals.store',$room),['move_in'=>today()->addDay()->toDateString()])->assertSessionHasErrors('rental');
        $this->get(route('rentals.manage'))->assertForbidden();
        $this->post(route('rentals.decide',$rental),['decision'=>'approve'])->assertForbidden();
        $this->actingAs($other)->post(route('rentals.cancel',$rental))->assertForbidden();
        $this->post(route('rentals.store',$room),['move_in'=>today()->addDay()->toDateString()])->assertRedirect(route('rentals.index'));
        $competing=Rental::where('user_id',$other->id)->sole();
        $this->actingAs($admin)->post(route('rentals.decide',$rental),['decision'=>'approve'])->assertSessionHasNoErrors();
        $this->assertSame('active',$rental->fresh()->status); $this->assertSame('terisi',$room->fresh()->status);
        $this->post(route('rentals.decide',$competing),['decision'=>'approve'])->assertSessionHasErrors('rental');
        $invoice=$rental->invoices()->sole();
        $this->actingAs($other)->post(route('rentals.report',$invoice),['reference'=>'X','paid_on'=>today()->toDateString()])->assertForbidden();
        $this->actingAs($tenant)->post(route('rentals.report',$invoice),['reference'=>'TEST-01','paid_on'=>today()->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame('review',$invoice->fresh()->status); $report=$invoice->reports()->sole();
        $this->post(route('rentals.report',$invoice),['reference'=>'TEST-DUP','paid_on'=>today()->toDateString()])->assertSessionHasErrors('rental');
        $this->post(route('rentals.verify',[$invoice,$report]),['decision'=>'accept'])->assertForbidden();
        $this->actingAs($admin)->post(route('rentals.verify',[$invoice,$report]),['decision'=>'reject','review_note'=>'Referensi belum cocok'])->assertSessionHasNoErrors();
        $this->assertSame('unpaid',$invoice->fresh()->status); $this->assertSame('rejected',$report->fresh()->status);
        $this->actingAs($tenant)->post(route('rentals.report',$invoice),['reference'=>'TEST-02','paid_on'=>today()->toDateString()])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('rentals.verify',[$invoice,$invoice->reports()->latest('id')->firstOrFail()]),['decision'=>'accept'])->assertSessionHasNoErrors();
        $this->assertSame('paid',$invoice->fresh()->status);
        $this->post(route('rentals.decide',$rental),['decision'=>'close'])->assertSessionHasNoErrors();
        $this->assertSame('tersedia',$room->fresh()->status); $this->assertSame('closed',$rental->fresh()->status);
    }
    public function test_repeated_invoice_submission_does_not_issue_another_period(): void
    {
        $room = $this->room();
        $tenant = User::factory()->create();
        $admin = $this->admin();
        $this->actingAs($tenant)->post(route('rentals.store', $room), ['move_in' => today()->toDateString()])->assertSessionHasNoErrors();
        $rental = Rental::sole();
        $this->actingAs($admin)->post(route('rentals.decide', $rental), ['decision' => 'approve'])->assertSessionHasNoErrors();
        $last = $rental->invoices()->sole();
        $form = ['last_invoice_id' => $last->id];
        $this->post(route('rentals.issue', $rental), $form)->assertSessionHasNoErrors();
        $this->post(route('rentals.issue', $rental), $form)->assertSessionHasErrors('rental');
        $this->assertSame(2, $rental->invoices()->count());
    }
    public function test_sample_room_is_not_bookable(): void
    {
        $kos=Kos::factory()->create(['slug'=>'kos-dummy-TEST','is_active'=>true]);
        $room=Room::factory()->for($kos)->create(['status'=>'tersedia','price'=>1250000]);
        $this->actingAs(User::factory()->create())->get(route('rentals.create',$room))->assertNotFound();
        $this->post(route('rentals.store',$room),['move_in'=>today()->toDateString()])->assertSessionHasErrors('rental');
        $this->assertDatabaseCount('rentals',0);
    }
}
