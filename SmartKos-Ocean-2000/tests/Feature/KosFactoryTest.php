<?php

namespace Tests\Feature;

use App\Models\Kos;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KosFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_factories_create_kos_with_related_rooms(): void
    {
        $kos = Kos::factory()
            ->has(Room::factory())
            ->create();
        $room = $kos->rooms()->sole();

        $this->assertModelExists($kos);
        $this->assertModelExists($room);
        $this->assertSame($kos->id, $room->kos_id);
    }

    public function test_seeded_kos_have_nine_rooms_and_at_least_six_available(): void
    {
        Kos::factory()->seedSamples();
        $kosRecords = Kos::query()->with('rooms')->get();

        $this->assertSame(5, $kosRecords->count());

        foreach ($kosRecords as $kos) {
            $this->assertSame(9, $kos->rooms->count());
            $this->assertGreaterThanOrEqual(
                6,
                $kos->rooms->where('status', 'tersedia')->count(),
            );
        }
    }
}
