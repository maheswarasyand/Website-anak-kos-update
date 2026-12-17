<?php

namespace Tests\Feature;

use App\Livewire\Rooms\KosExplorer;
use App\Models\Kos;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\KosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RoomViewerTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_is_available_without_any_catalog_data(): void
    {
        $this->get(route('rooms.demo'))->assertOk()->assertSee('<kos-viewer', false)->assertSee('Kamar 101')->assertSee('Properti fiktif');
        $this->get(route('rooms.index'))->assertOk()->assertSee(route('rooms.demo'), false);
    }

    public function test_guests_can_browse_rooms_without_private_dashboard(): void
    {
        $this->seed(KosSeeder::class);
        $this->get(route('rooms.index'))->assertOk()->assertSee('<kos-viewer', false)->assertSee('Cari Kos 3D')->assertDontSee('Catat pengeluaran');
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_signed_in_user_sees_the_kos_search_page_with_the_3d_viewer(): void
    {
        $this->seed(KosSeeder::class);
        $this->actingAs(User::factory()->create());

        $this->get(route('rooms.index'))
            ->assertOk()
            ->assertSee('Cari Kos 3D')
            ->assertSee('Kos Pelangi Meruya')
            ->assertSee('<kos-viewer', false);

        $component = Livewire::test(KosExplorer::class);

        $this->assertSame(6, $component->viewData('results')->perPage());
        $this->assertCount(6, $component->viewData('results'));
        $component
            ->assertSee('aria-label="Navigasi halaman kos"', false)
            ->assertSee('wire:click="gotoPage(1)"', false)
            ->assertSee('wire:click="gotoPage(5)"', false)
            ->call('gotoPage', 2);

        $this->assertSame(2, $component->viewData('results')->currentPage());
        $this->assertCount(6, $component->viewData('results'));
    }

    public function test_seeder_is_idempotent_and_every_kos_fits_the_3d_layout(): void
    {
        $this->seed(KosSeeder::class);
        $this->seed(KosSeeder::class);

        $this->assertSame(3000, Kos::query()->whereHas('rooms')->count());
        $this->assertSame(27000, Room::query()->count());

        foreach (Room::query()->get() as $room) {
            $this->assertContains($room->slot, [0, 1, 2]);
            $this->assertGreaterThanOrEqual(1, $room->floor);
            $this->assertContains($room->status, ['tersedia', 'terisi']);
        }

        foreach (Kos::query()->with('rooms')->get() as $kos) {
            $this->assertSame(9, $kos->rooms->count());
            $this->assertGreaterThanOrEqual(6, $kos->rooms->where('status', 'tersedia')->count());
        }
    }

    public function test_search_hides_kos_without_rooms(): void
    {
        Kos::factory()->create(['name' => 'Kos Tanpa Kamar']);
        $this->seed(KosSeeder::class);
        $this->actingAs(User::factory()->create());

        Livewire::test(KosExplorer::class)
            ->assertSee('Kos Pelangi Meruya')
            ->assertDontSee('Kos Tanpa Kamar');
    }

    public function test_search_filters_kos_by_area(): void
    {
        $this->seed(KosSeeder::class);
        $this->actingAs(User::factory()->create());

        Livewire::test(KosExplorer::class)
            ->set('area', 'Joglo')
            ->assertSee('Kos Putri Mawar Joglo')
            ->assertDontSee('Kos Pelangi Meruya');
    }

    public function test_search_filters_by_price_and_facilities_and_shows_empty_state(): void
    {
        $this->seed(KosSeeder::class);
        $this->actingAs(User::factory()->create());

        Livewire::test(KosExplorer::class)
            ->set('maxPrice', 1)
            ->set('facilities', ['kamar_mandi_dalam'])
            ->assertSee('Kos tidak ditemukan');

        Livewire::test(KosExplorer::class)
            ->set('maxPrice', 1000000)
            ->assertSee('Kos Karang Tengah Asri')
            ->assertDontSee('Kos Kebon Jeruk Nyaman');
    }

    public function test_results_are_sorted_by_distance_to_the_campus_by_default(): void
    {
        $this->seed(KosSeeder::class);
        $this->actingAs(User::factory()->create());

        $component = Livewire::test(KosExplorer::class);

        $this->assertSame(
            Kos::query()->where('slug', 'kos-pelangi-meruya')->value('id'),
            $component->get('selectedId'),
        );
    }

    public function test_admin_link_is_shown_in_the_sidebar_only_for_admins(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk()->assertDontSee('Panel Admin');

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Panel Admin');
    }

    public function test_only_admins_can_open_the_admin_panel(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/admin')->assertForbidden();

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin)->get('/admin')->assertOk();
    }
}
