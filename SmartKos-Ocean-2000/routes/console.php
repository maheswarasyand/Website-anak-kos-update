<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pengingat tagihan lewat email setiap pagi. Jalankan `php artisan schedule:work` saat development.
Schedule::command('bills:remind')->dailyAt('08:00')->withoutOverlapping();

// Ringkasan pagi untuk pengguna yang mengaktifkannya.
Schedule::command('digest:send')->dailyAt('07:00')->withoutOverlapping();
