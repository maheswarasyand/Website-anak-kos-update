<?php

namespace Database\Factories;

use App\Models\Kos;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * @extends Factory<Kos>
 */
class KosFactory extends Factory
{
    private const DUMMY_LOCATIONS = [
        ['Meruya', 'Jakarta Barat', -6.2102, 106.7391],
        ['Joglo', 'Jakarta Barat', -6.2305, 106.7440],
        ['Kebon Jeruk', 'Jakarta Barat', -6.1878, 106.7673],
        ['Srengseng', 'Jakarta Barat', -6.2128, 106.7600],
        ['Cipondoh', 'Tangerang', -6.1960, 106.7000],
        ['Karang Tengah', 'Tangerang', -6.2255, 106.7238],
        ['Ciledug', 'Tangerang', -6.2370, 106.7140],
        ['Kembangan', 'Jakarta Barat', -6.1900, 106.7400],
        ['Pesanggrahan', 'Jakarta Selatan', -6.2500, 106.7600],
        ['Pamulang', 'Tangerang Selatan', -6.3400, 106.7400],
    ];

    private const DUMMY_NAME_PREFIXES = [
        'Harmoni',
        'Asri',
        'Nyaman',
        'Sejahtera',
        'Melati',
        'Anggrek',
        'Cendana',
        'Purnama',
        'Bintang',
        'Nusantara',
    ];

    private const ROOM_SETS = ['hemat', 'meja', 'ac', 'full'];

    /**
     * @var array<int, array<string, mixed>>
     */
    private const SAMPLE_DATA = [
        [
            'name' => 'Kos Pelangi Meruya',
            'slug' => 'kos-pelangi-meruya',
            'area' => 'Meruya',
            'city' => 'Jakarta Barat',
            'address' => 'Jl. Meruya Selatan, Kembangan, Jakarta Barat',
            'latitude' => -6.2102,
            'longitude' => 106.7391,
            'gender_type' => 'campur',
            'contact_phone' => '081200000001',
            'description' => 'Kos dua lantai dekat kampus, cocok untuk mahasiswa. Akses mudah ke angkutan umum dan warung makan.',
            'is_active' => true,
            'rooms' => [
                ['Kamar A1', 1, 0, 1200000, 'tersedia', 'meja'],
                ['Kamar A2', 1, 1, 1650000, 'terisi', 'full'],
                ['Kamar A3', 1, 2, 1000000, 'tersedia', 'hemat'],
                ['Kamar B1', 2, 0, 1750000, 'tersedia', 'full'],
                ['Kamar B2', 2, 1, 1450000, 'terisi', 'ac'],
                ['Kamar B3', 2, 2, 1850000, 'tersedia', 'full'],
                ['Kamar C1', 3, 0, 1550000, 'tersedia', 'ac'],
                ['Kamar C2', 3, 1, 1700000, 'terisi', 'meja'],
                ['Kamar C3', 3, 2, 1900000, 'tersedia', 'full'],
            ],
        ],
        [
            'name' => 'Kos Putri Mawar Joglo',
            'slug' => 'kos-putri-mawar-joglo',
            'area' => 'Joglo',
            'city' => 'Jakarta Barat',
            'address' => 'Jl. Joglo Raya, Kembangan, Jakarta Barat',
            'latitude' => -6.2305,
            'longitude' => 106.7440,
            'gender_type' => 'putri',
            'contact_phone' => '081200000002',
            'description' => 'Kos khusus putri dengan lingkungan tenang dan penjagaan 24 jam.',
            'is_active' => true,
            'rooms' => [
                ['Mawar 1', 1, 0, 1400000, 'tersedia', 'ac'],
                ['Mawar 2', 1, 1, 1300000, 'terisi', 'meja'],
                ['Mawar 3', 1, 2, 1600000, 'tersedia', 'full'],
                ['Melati 1', 2, 0, 1500000, 'tersedia', 'ac'],
                ['Melati 2', 2, 1, 1750000, 'terisi', 'full'],
                ['Melati 3', 2, 2, 1650000, 'tersedia', 'meja'],
                ['Anggrek 1', 3, 0, 1800000, 'tersedia', 'ac'],
                ['Anggrek 2', 3, 1, 1900000, 'terisi', 'full'],
                ['Anggrek 3', 3, 2, 1700000, 'tersedia', 'meja'],
            ],
        ],
        [
            'name' => 'Kos Karang Tengah Asri',
            'slug' => 'kos-karang-tengah-asri',
            'area' => 'Karang Tengah',
            'city' => 'Tangerang',
            'address' => 'Jl. Karang Tengah Raya, Cipondoh, Tangerang',
            'latitude' => -6.2255,
            'longitude' => 106.7238,
            'gender_type' => 'campur',
            'contact_phone' => '081200000003',
            'description' => 'Pilihan hemat dengan banyak kamar dan parkir luas untuk motor.',
            'is_active' => true,
            'rooms' => [
                ['K1', 1, 0, 850000, 'tersedia', 'hemat'],
                ['K2', 1, 1, 900000, 'tersedia', 'hemat'],
                ['K3', 1, 2, 1100000, 'terisi', 'meja'],
                ['K4', 2, 0, 1000000, 'tersedia', 'meja'],
                ['K5', 2, 1, 1250000, 'tersedia', 'ac'],
                ['K6', 2, 2, 1250000, 'terisi', 'ac'],
                ['K7', 3, 0, 950000, 'tersedia', 'hemat'],
                ['K8', 3, 1, 1050000, 'terisi', 'meja'],
                ['K9', 3, 2, 1150000, 'tersedia', 'ac'],
            ],
        ],
        [
            'name' => 'Kos Srengseng Residence',
            'slug' => 'kos-srengseng-residence',
            'area' => 'Srengseng',
            'city' => 'Jakarta Barat',
            'address' => 'Jl. Srengseng Raya, Kembangan, Jakarta Barat',
            'latitude' => -6.2128,
            'longitude' => 106.7600,
            'gender_type' => 'putra',
            'contact_phone' => '081200000004',
            'description' => 'Kos putra modern dengan dapur bersama dan ruang santai di lantai atas.',
            'is_active' => true,
            'rooms' => [
                ['S1', 1, 0, 1500000, 'tersedia', 'ac'],
                ['S2', 1, 1, 1500000, 'terisi', 'ac'],
                ['S3', 1, 2, 1900000, 'tersedia', 'full'],
                ['S4', 2, 0, 1600000, 'tersedia', 'ac'],
                ['S5', 2, 1, 2000000, 'tersedia', 'full'],
                ['S6', 2, 2, 1750000, 'tersedia', 'meja'],
                ['S7', 3, 0, 1850000, 'terisi', 'ac'],
                ['S8', 3, 1, 2100000, 'tersedia', 'full'],
                ['S9', 3, 2, 1800000, 'tersedia', 'ac'],
            ],
        ],
        [
            'name' => 'Kos Kebon Jeruk Nyaman',
            'slug' => 'kos-kebon-jeruk-nyaman',
            'area' => 'Kebon Jeruk',
            'city' => 'Jakarta Barat',
            'address' => 'Jl. Kebon Jeruk Raya, Jakarta Barat',
            'latitude' => -6.1878,
            'longitude' => 106.7673,
            'gender_type' => 'campur',
            'contact_phone' => '081200000005',
            'description' => 'Dekat pusat perbelanjaan dan halte, ideal untuk pekerja dan mahasiswa.',
            'is_active' => true,
            'rooms' => [
                ['KJ1', 1, 0, 1800000, 'tersedia', 'ac'],
                ['KJ2', 1, 1, 2100000, 'terisi', 'full'],
                ['KJ3', 1, 2, 2400000, 'tersedia', 'full'],
                ['KJ4', 2, 0, 1900000, 'tersedia', 'ac'],
                ['KJ5', 2, 1, 2200000, 'terisi', 'full'],
                ['KJ6', 2, 2, 2000000, 'tersedia', 'meja'],
                ['KJ7', 3, 0, 2300000, 'tersedia', 'full'],
                ['KJ8', 3, 1, 1950000, 'tersedia', 'ac'],
                ['KJ9', 3, 2, 2250000, 'tersedia', 'full'],
            ],
        ],
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->unique()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'area' => $this->faker->city(),
            'city' => $this->faker->city(),
            'address' => $this->faker->address(),
            'latitude' => $this->faker->latitude(-6.3, -6.1),
            'longitude' => $this->faker->longitude(106.6, 106.9),
            'gender_type' => $this->faker->randomElement(['putra', 'putri', 'campur']),
            'contact_phone' => $this->faker->phoneNumber(),
            'description' => $this->faker->paragraph(),
            'is_active' => $this->faker->boolean(80),
        ];
    }

    public function seedSamples(int $totalKos = 5): void
    {
        foreach (self::SAMPLE_DATA as $item) {
            $kos = Kos::query()->updateOrCreate(
                ['slug' => $item['slug']],
                Arr::except($item, ['rooms']),
            );

            foreach ($item['rooms'] as $index => [$name, $floor, $slot, $price, $status, $set]) {
                Room::query()->updateOrCreate(
                    ['kos_id' => $kos->id, 'floor' => $floor, 'slot' => $slot],
                    RoomFactory::sampleAttributes($name, $price, $status, $set, $index),
                );
            }
        }

        $dummyCount = max(0, $totalKos - count(self::SAMPLE_DATA));

        if ($dummyCount === 0) {
            return;
        }

        $timestamps = now();
        $dummyKos = [];
        $dummySlugs = [];

        for ($number = count(self::SAMPLE_DATA) + 1; $number <= count(self::SAMPLE_DATA) + $dummyCount; $number++) {
            $location = self::DUMMY_LOCATIONS[($number - 1) % count(self::DUMMY_LOCATIONS)];
            [$area, $city, $latitude, $longitude] = $location;
            $latitudeDirection = $latitude < (float) config('kos.campus.latitude') ? -1 : 1;
            $longitudeDirection = $longitude < (float) config('kos.campus.longitude') ? -1 : 1;
            $slug = 'kos-dummy-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
            $dummySlugs[] = $slug;
            $dummyKos[] = [
                'name' => 'Kos '.self::DUMMY_NAME_PREFIXES[($number - 1) % count(self::DUMMY_NAME_PREFIXES)].' '.str_pad((string) $number, 4, '0', STR_PAD_LEFT),
                'slug' => $slug,
                'area' => $area,
                'city' => $city,
                'address' => 'Jl. '.$area.' Raya No. '.$number,
                'latitude' => $latitude + ($latitudeDirection * (0.02 + (($number % 9) * 0.001))),
                'longitude' => $longitude + ($longitudeDirection * (0.02 + (($number % 11) * 0.001))),
                'gender_type' => ['putra', 'putri', 'campur'][$number % 3],
                'contact_phone' => '0812'.str_pad((string) $number, 8, '0', STR_PAD_LEFT),
                'description' => 'Kos nyaman dengan kamar bersih dan akses mudah ke area '.$area.'.',
                'is_active' => true,
                'created_at' => $timestamps,
                'updated_at' => $timestamps,
            ];
        }

        foreach (array_chunk($dummyKos, 50) as $kosChunk) {
            Kos::query()->upsert(
                $kosChunk,
                ['slug'],
                ['name', 'area', 'city', 'address', 'latitude', 'longitude', 'gender_type', 'contact_phone', 'description', 'is_active', 'updated_at'],
            );
        }

        $kosIdsBySlug = Kos::query()
            ->whereIn('slug', $dummySlugs)
            ->pluck('id', 'slug');
        $dummyRooms = [];

        for ($number = count(self::SAMPLE_DATA) + 1; $number <= count(self::SAMPLE_DATA) + $dummyCount; $number++) {
            $slug = 'kos-dummy-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
            $kosId = $kosIdsBySlug->get($slug);

            if ($kosId === null) {
                throw new \RuntimeException('Failed to find seeded kos '.$slug.'.');
            }

            for ($floor = 1; $floor <= 3; $floor++) {
                for ($slot = 0; $slot <= 2; $slot++) {
                    $position = (($floor - 1) * 3) + $slot;
                    $set = self::ROOM_SETS[($number + $position) % count(self::ROOM_SETS)];
                    $roomAttributes = RoomFactory::sampleAttributes(
                        'Kamar '.($position + 1),
                        800000 + ((($number + $position) % 18) * 100000),
                        $position % 3 === 2 ? 'terisi' : 'tersedia',
                        $set,
                        $position,
                    );
                    $dummyRooms[] = [
                        'kos_id' => $kosId,
                        'floor' => $floor,
                        'slot' => $slot,
                        ...$roomAttributes,
                        'facilities' => json_encode($roomAttributes['facilities'], JSON_THROW_ON_ERROR),
                        'created_at' => $timestamps,
                        'updated_at' => $timestamps,
                    ];
                }
            }
        }

        foreach (array_chunk($dummyRooms, 50) as $roomChunk) {
            Room::query()->upsert(
                $roomChunk,
                ['kos_id', 'floor', 'slot'],
                ['name', 'size', 'price', 'status', 'color', 'facilities', 'description', 'updated_at'],
            );
        }
    }
}
