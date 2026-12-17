<?php

namespace Database\Seeders\GayaHidup;

use App\Models\Kos;
use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $desiredSlots = collect(range(0, 99))
            ->map(fn (int $index): array => [
                'floor' => intdiv($index, 3) + 1,
                'slot' => $index % 3,
            ]);

        Kos::query()->has('rooms', '<', 9)->each(function (Kos $kos) use ($desiredSlots): void {
            $existingSlots = $kos->rooms()
                ->get(['floor', 'slot'])
                ->mapWithKeys(fn (Room $room): array => [$room->floor.'|'.$room->slot => true]);
            $missingSlots = $desiredSlots
                ->reject(fn (array $slot): bool => $existingSlots->has($slot['floor'].'|'.$slot['slot']))
                ->values();

            if ($missingSlots->isEmpty()) {
                return;
            }

            Room::factory()->count($missingSlots->count())->sequence(...$missingSlots->all())->create([
                'kos_id' => $kos->id,
            ]);
        });
    }
}
