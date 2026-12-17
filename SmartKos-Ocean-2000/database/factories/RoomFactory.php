<?php

namespace Database\Factories;

use App\Models\Kos;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    private const COLORS = ['#DCEBFA', '#E1F5EC', '#FFF1DC', '#E6EEFB', '#DFF3FA', '#E8F6F0'];

    private const SETS = [
        'hemat' => ['kasur', 'lemari', 'jendela', 'wifi'],
        'meja' => ['kasur', 'lemari', 'meja', 'jendela', 'wifi'],
        'ac' => ['kasur', 'lemari', 'meja', 'jendela', 'wifi', 'ac'],
        'full' => ['kasur', 'lemari', 'meja', 'jendela', 'wifi', 'ac', 'kamar_mandi_dalam'],
    ];

    private const DESCRIPTIONS = [
        'hemat' => 'Kamar sederhana yang terang dan terjangkau untuk kebutuhan dasar.',
        'meja' => 'Kamar lengkap dengan meja belajar, nyaman untuk kuliah dan mengerjakan tugas.',
        'ac' => 'Kamar ber-AC yang sejuk dengan meja kerja dan lemari.',
        'full' => 'Kamar paling lengkap: AC, kamar mandi dalam, dan meja kerja.',
    ];

    /**
     * @return array<string, mixed>
     */
    public static function sampleAttributes(
        string $name,
        int $price,
        string $status,
        string $set,
        int $index,
    ): array {
        return [
            'name' => $name,
            'size' => $set === 'hemat' ? '3 x 3,5 m' : '3 x 4 m',
            'price' => $price,
            'status' => $status,
            'color' => self::COLORS[$index % count(self::COLORS)],
            'facilities' => self::SETS[$set],
            'description' => self::DESCRIPTIONS[$set],
        ];
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $setType = $this->faker->randomElement(['hemat', 'meja', 'ac', 'full']);

        return [
            'kos_id' => Kos::factory(),
            'name' => 'Kamar '.$this->faker->regexify('[A-Z][1-9]'),
            'floor' => $this->faker->numberBetween(1, 3),
            'slot' => $this->faker->numberBetween(0, 2),
            'size' => $setType === 'hemat' ? '3 x 3,5 m' : '3 x 4 m',
            'price' => $this->faker->numberBetween(800, 2500) * 1000,
            'status' => $this->faker->randomElement(['tersedia', 'terisi']),
            'color' => $this->faker->randomElement(self::COLORS),
            'facilities' => self::SETS[$setType],
            'description' => self::DESCRIPTIONS[$setType],
        ];
    }
}
