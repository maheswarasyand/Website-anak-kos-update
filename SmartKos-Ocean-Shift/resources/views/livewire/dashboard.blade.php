<div class="sk-dashboard">
    @php
        $hour = now()->hour;
        $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
        $firstName = \Illuminate\Support\Str::of((string) auth()->user()->name)->before(' ')->toString();
    @endphp

    @section('title', 'Beranda')
    @section('subtitle', 'Ringkasan aktivitas kos kamu hari ini')

    {{-- Ringkasan utama --}}
    @php
        $budgetTotal = $currentBudget->total_budget ?? 0;
        $pct = $budgetTotal > 0 ? min(100, max(0, ($totalSpent / $budgetTotal) * 100)) : 0;
    @endphp
    <div class="sk-dashboard-heading">
        <div>
            <p class="sk-eyebrow"><span class="sk-date-dot" aria-hidden="true"></span> {{ now()->translatedFormat('l, d F Y') }}</p>
            <h2>{{ $greeting }}, <em>{{ $firstName }}.</em></h2>
            <p>Uang, agenda, dan kebutuhan kos dalam satu tempat.</p>
        </div>
        <a class="btn-primary sk-primary-action" href="{{ route($budgetTotal > 0 ? 'expenses.index' : 'budgets.index') }}" wire:navigate>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg> {{ $budgetTotal > 0 ? 'Catat pengeluaran' : 'Buat anggaran' }}
        </a>
    </div>

    <div class="sk-bento">
        <section class="sk-wallet" aria-label="Ringkasan anggaran bulan ini">
            <div class="sk-wallet-art" aria-hidden="true"></div>
            <div class="sk-wallet-top"><span class="sk-wallet-tag"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 6h17v14H3zM3 6l14-3v3m-2 7h6v4h-6z" stroke-linejoin="round"/></svg> Anggaran kos</span><span>{{ now()->translatedFormat('F Y') }}</span></div>
            <div class="sk-wallet-main"><p>Sisa anggaran</p><strong>Rp {{ number_format($remaining, 0, ',', '.') }}</strong></div>
            @if ($budgetTotal > 0)
                <div class="sk-wallet-meter">
                    <div class="sk-wallet-progress"><span>{{ round(($totalSpent / $budgetTotal) * 100) }}% terpakai</span><span>Rp {{ number_format($budgetTotal, 0, ',', '.') }}</span></div>
                    <div class="sk-progress" role="progressbar" aria-label="Persentase anggaran terpakai" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ round($pct) }}"><span style="width: {{ $pct }}%"></span></div>
                </div>
                @if ($totalSpent > $budgetTotal)
                    <p class="sk-wallet-note">Melebihi anggaran Rp {{ number_format($totalSpent - $budgetTotal, 0, ',', '.') }}</p>
                @endif
            @else
                <p class="sk-wallet-note">Belum ada anggaran. Buat anggaran untuk mulai memantau pengeluaran.</p>
            @endif
            <div class="sk-wallet-footer"><div><span>Pengeluaran bulan ini</span><b>Rp {{ number_format($totalSpent, 0, ',', '.') }}</b></div><a href="{{ route('budgets.index') }}" wire:navigate>Atur anggaran <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10"/></svg></a></div>
        </section>
        <section class="sk-today card" aria-label="Aktivitas hari ini">
            <div class="sk-today-header"><div><p class="sk-eyebrow">Aktivitas</p><h3>Hari ini</h3></div><div class="sk-day"><span>{{ now()->translatedFormat('M') }}</span><b>{{ now()->format('d') }}</b></div></div>
            @foreach ([
                ['Agenda hari ini', $todaySchedules->count(), 'schedules.index', 'calendar', 'M5 5h14v15H5zM8 3v4m8-4v4M5 10h14'],
                ['Tugas belum selesai', $pendingTasks, 'tasks.index', 'tasks', 'M5 5h14v15H5zM8 12l3 3 5-6'],
                ['Stok menipis', $lowStockItems->count(), 'inventory.index', 'stock', 'M4 7l8-4 8 4v10l-8 4-8-4zM4 7l8 4 8-4m-8 4v10'],
            ] as [$label, $count, $route, $tone, $path])
                <a href="{{ route($route) }}" wire:navigate class="sk-today-row"><span class="sk-today-icon sk-tone-{{ $tone }}"><svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}"/></svg></span><span>{{ $label }}</span><b>{{ $count }}</b><span aria-hidden="true" class="sk-chevron">›</span></a>
            @endforeach
            <a class="sk-today-link" href="{{ route('schedules.index') }}" wire:navigate>Lihat kalender <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10"/></svg></a>
        </section>
    </div>

    <section class="sk-shortcuts" aria-label="Akses cepat">
        <div class="sk-section-heading"><h3>Akses cepat</h3><p>Langsung ke kegiatanmu.</p></div>
        <div class="sk-quick-grid">
            @foreach ([
                ['Tugas', 'tasks.index', 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z', 'mint'],
                ['Jadwal', 'schedules.index', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'blue'],
                ['Belanja', 'shopping.index', 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2 2h12m0 3a2 2 0 100 4 2 2 0 000-4zm-8 0a2 2 0 100 4 2 2 0 000-4z', 'cyan'],
                ['Tagihan', 'bills.index', 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z', 'orange'],
                ['Resep', 'recipes.index', 'M12 6v14M3 5h5a4 4 0 0 1 4 2 4 4 0 0 1 4-2h5v14h-5a4 4 0 0 0-4 2 4 4 0 0 0-4-2H3z', 'mint'],
                ['Cari kos 3D', 'rooms.index', 'M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9', 'blue'],
            ] as [$tileLabel, $tileRoute, $tileIcon, $tileTone])
                <a href="{{ route($tileRoute) }}" wire:navigate class="sk-quick-tile">
                    <span class="sk-shortcut-icon sk-shortcut-{{ $tileTone }}"><svg width="25" height="25" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $tileIcon }}"/></svg></span>
                    <span>{{ $tileLabel }}</span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="sk-ai-banner"><div class="sk-ai-copy"><span class="sk-ai-icon" aria-hidden="true"><svg width="30" height="30" viewBox="0 0 32 32" fill="none"><path d="M16 2c1.7 8.5 5.5 12.3 14 14-8.5 1.7-12.3 5.5-14 14C14.3 21.5 10.5 17.7 2 16 10.5 14.3 14.3 10.5 16 2Z" fill="currentColor"/></svg></span><div><h3>Butuh bantuan? Tanya KostBot.</h3><p>Catat pengeluaran atau cari ide masak lewat chat.</p></div></div><a href="{{ route('chat.index') }}" wire:navigate class="btn-primary">Buka KostBot <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10"/></svg></a></section>

    {{-- GRAFIK + DAFTAR --}}
    <div class="sk-section-heading"><h3>Ringkasan aktivitas</h3><p>Pantau uang, jadwal, dan kebutuhanmu.</p></div>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 card card-pad">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="section-title">Pengeluaran 6 bulan terakhir</h3>
                    <p class="section-sub">Total pengeluaran per bulan</p>
                </div>
                <span class="badge-neutral">6 bulan</span>
            </div>
            <x-bar-chart :data="$chartData" />
        </div>

        <div class="card card-pad">
            <div class="flex items-center justify-between mb-4">
                <h3 class="section-title">Stok menipis</h3>
                <a href="{{ route('inventory.index') }}" wire:navigate
                    class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">Kelola →</a>
            </div>
            @forelse($lowStockItems as $item)
                <div class="flex items-center gap-3 py-3 border-b border-slate-50 last:border-0">
                    <div class="shrink-0 w-9 h-9 rounded-xl bg-amber-50 grid place-items-center text-amber-600">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-slate-800 truncate">{{ $item->ingredient->name }}</p>
                        <p class="text-xs text-slate-400">{{ $item->quantity }} {{ $item->ingredient->unit }} tersisa
                        </p>
                    </div>
                </div>
            @empty
                <x-empty-state title="Stok aman" message="Semua bahan masih cukup." />
            @endforelse
        </div>

        <div class="lg:col-span-2 card card-pad">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="section-title">Jadwal hari ini</h3>
                    <p class="section-sub">{{ now()->translatedFormat('l, d F Y') }}</p>
                </div>
                <a href="{{ route('schedules.index') }}" wire:navigate
                    class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">Lihat semua →</a>
            </div>
            @forelse($todaySchedules as $schedule)
                <div class="flex items-center gap-3 py-3 border-b border-slate-50 last:border-0">
                    <div class="shrink-0 w-1.5 h-10 rounded-full bg-gradient-to-b from-indigo-500 to-violet-600"></div>
                    <div class="flex-1 min-w-0">
                        <p class="font-medium text-slate-800 truncate">{{ $schedule->title }}</p>
                        <p class="text-xs text-slate-400">{{ $schedule->start_time->format('H:i') }} ·
                            {{ $schedule->category ?? 'Umum' }}</p>
                    </div>
                    <span class="badge-info">{{ $schedule->start_time->format('H:i') }}</span>
                </div>
            @empty
                <x-empty-state title="Tidak ada jadwal hari ini" message="Nikmati hari santaimu." />
            @endforelse
        </div>

        <div class="card card-pad">
            <div class="flex items-center justify-between mb-4">
                <h3 class="section-title">Pengingat</h3>
                <a href="{{ route('reminders.index') }}" wire:navigate
                    class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">Semua →</a>
            </div>
            @forelse($upcomingReminders as $reminder)
                <div class="flex items-start gap-3 py-3 border-b border-slate-50 last:border-0">
                    <div class="shrink-0 w-8 h-8 rounded-lg bg-indigo-50 grid place-items-center text-indigo-600">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-800 truncate">{{ $reminder->title }}</p>
                        <p class="text-xs text-slate-400">{{ $reminder->reminder_time->diffForHumans() }}</p>
                    </div>
                </div>
            @empty
                <x-empty-state title="Tidak ada pengingat" message="Kamu bebas dari pengingat." />
            @endforelse
        </div>
    </div>
    <div class="sk-insight-wrap"><livewire:insights.ai-insights /></div>
</div>
