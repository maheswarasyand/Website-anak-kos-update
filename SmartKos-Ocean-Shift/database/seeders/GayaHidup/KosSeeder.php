<?php

namespace Database\Seeders\GayaHidup;

use App\Models\Kos;
use Illuminate\Database\Seeder;

class KosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Kos::factory(100)->create();
    }
}
