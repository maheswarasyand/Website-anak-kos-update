<?php

namespace Database\Seeders;

use App\Models\Kos;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk fitur pencarian kos dan Kamar 3D.
 * Nama, alamat, nomor telepon, dan koordinat hanyalah contoh perkiraan;
 * ganti dengan data kos yang sebenarnya lewat panel admin.
 * Aman dijalankan berulang kali.
 */
class KosSeeder extends Seeder
{
    public function run(): void
    {
        Kos::factory()->seedSamples(3000);
    }
}
