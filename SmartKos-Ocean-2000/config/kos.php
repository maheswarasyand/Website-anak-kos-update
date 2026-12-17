<?php

/*
|--------------------------------------------------------------------------
| Pengaturan fitur pencarian kos dan Kamar 3D
|--------------------------------------------------------------------------
|
| "campus" adalah titik acuan untuk menghitung jarak kos ke kampus atau
| tempat kerjamu. Ganti koordinatnya sesuai lokasi yang kamu mau.
| Data kos dan kamar dikelola lewat panel admin (menu Kos dan Kamar).
|
*/

return [
    'campus' => [
        'name' => env('KOS_CAMPUS_NAME', 'Kampus UMB Meruya'),
        'latitude' => (float) env('KOS_CAMPUS_LAT', -6.2089),
        'longitude' => (float) env('KOS_CAMPUS_LNG', 106.7378),
    ],

    'price_options' => [
        1000000 => 'Sampai Rp 1 juta',
        1500000 => 'Sampai Rp 1,5 juta',
        2000000 => 'Sampai Rp 2 juta',
        3000000 => 'Sampai Rp 3 juta',
    ],
];
