<?php

namespace App\Http\Controllers;

use App\Models\Kos;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LandingController extends Controller
{
    public function __invoke(): View|RedirectResponse
    {
        // Default jika tabel belum ada
        $stats = [
            'kos' => 0,
            'rooms' => 0,
            'areas' => 0,
        ];
        $featured = collect();

        if (Schema::hasTable('kos') && Schema::hasTable('rooms')) {
            // 1. Hitung statistik dengan query agregat (tanpa memuat model)
            $stats = [
                'kos' => Kos::query()->where('is_active', true)->count(),

                // Hitung kamar tersedia langsung di database
                'rooms' => DB::table('rooms')
                    ->join('kos', 'rooms.kos_id', '=', 'kos.id')
                    ->where('kos.is_active', true)
                    ->where('rooms.status', 'tersedia')
                    ->count(),

                // Hitung area unik langsung di database
                'areas' => Kos::query()
                    ->where('is_active', true)
                    ->distinct()
                    ->count('area'),
            ];

            // 2. Ambil 3 kos teratas berdasarkan jumlah kamar tersedia
            //    Gunakan withCount agar tidak memuat model Room
            $featured = Kos::query()
                ->where('is_active', true)
                ->whereHas('rooms')
                ->withCount('rooms')
                ->withCount(['rooms as available_rooms_count' => fn ($query) => $query->where('status', 'tersedia')])
                ->withMin('rooms', 'price')
                ->orderByDesc('available_rooms_count')
                ->take(3)
                ->get();
        }

        return view('landing', [
            'stats' => $stats,
            'featured' => $featured,
        ]);
    }
}
