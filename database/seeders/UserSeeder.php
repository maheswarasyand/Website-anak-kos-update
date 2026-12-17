<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Admin SmartKos',
                'password' => 'AdminSmartKos2026!',
                'is_admin' => true,
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'agus@gmail.com'],
            [
                'name' => 'Agus',
                'password' => 'AgusSmartKos2026!',
                'is_admin' => false,
            ],
        );

        User::factory(4)->create();
    }
}
