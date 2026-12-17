@php
    $navGroups = [
        [
            'label' => 'Utama',
            'items' => [
                [
                    'label' => 'Beranda',
                    'route' => 'dashboard',
                    'icon' =>
                        'M3 12l9-9 9 9M5 10v10a1 1 0 001 1h3a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1h3a1 1 0 001-1V10',
                ],
            ],
        ],
        [
            'label' => 'Keuangan',
            'items' => [
                [
                    'label' => 'Anggaran',
                    'route' => 'budgets.index',
                    'icon' =>
                        'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                ],
                [
                    'label' => 'Pengeluaran',
                    'route' => 'expenses.index',
                    'icon' =>
                        'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
                ],
                [
                    'label' => 'Tagihan',
                    'route' => 'bills.index',
                    'icon' =>
                        'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z',
                ],
                [
                    'label' => 'Laporan',
                    'route' => 'reports.index',
                    'icon' =>
                        'M9 17v-6m3 6V7m3 10v-4M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z',
                ],
            ],
        ],
        [
            'label' => 'Tugas & agenda',
            'items' => [
                [
                    'label' => 'Tugas',
                    'route' => 'tasks.index',
                    'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
                ],
                [
                    'label' => 'Jadwal',
                    'route' => 'schedules.index',
                    'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
                ],
                [
                    'label' => 'Pengingat',
                    'route' => 'reminders.index',
                    'icon' =>
                        'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9',
                ],
            ],
        ],
        [
            'label' => 'Kebutuhan kos',
            'items' => [
                [
                    'label' => 'Resep',
                    'route' => 'recipes.index',
                    'icon' =>
                        'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
                ],
                [
                    'label' => 'Menu mingguan',
                    'route' => 'meals.index',
                    'icon' =>
                        'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
                ],
                [
                    'label' => 'Daftar belanja',
                    'route' => 'shopping.index',
                    'icon' =>
                        'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z',
                ],
                [
                    'label' => 'Cari Kos 3D',
                    'route' => 'rooms.index',
                    'icon' =>
                        'M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9',
                ],
                [
                    'label' => 'Stok bahan',
                    'route' => 'inventory.index',
                    'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
                ],
            ],
        ],
        [
            'label' => 'Bantuan',
            'items' => [
                [
                    'label' => 'KostBot AI',
                    'route' => 'chat.index',
                    'icon' =>
                        'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z',
                ],
            ],
        ],
    ];
@endphp

<div class="flex h-full flex-col">
    <div class="sk-sidebar-brand flex h-20 items-center gap-3 border-b border-white/10 px-5">
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-white p-1 shadow-lg shadow-black/25"><img src="{{ asset('images/logo.png') }}" alt="" width="40" height="40" class="h-full w-full object-contain"></span>
        <div>
            <p class="text-base font-bold leading-none text-white">SmartKos</p>
            <p class="mt-1 text-[11px] font-medium tracking-[0.14em] text-violet-300 uppercase">Teman anak kos</p>
        </div>
        <button class="sk-close-menu lg:hidden" type="button" @click="sidebarOpen = false" aria-label="Tutup menu"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="m6 6 12 12M18 6 6 18" stroke-linecap="round"/></svg></button>
    </div>

    <nav class="sk-nav flex-1 overflow-y-auto px-3 py-4" aria-label="Menu utama">
        @foreach ($navGroups as $group)
            <div class="sk-nav-group mb-5">
                <p class="mb-2 px-3 text-[10px] font-semibold uppercase tracking-[0.2em] text-indigo-300/70">
                    {{ $group['label'] }}</p>
                <div class="space-y-1">
                    @foreach ($group['items'] as $item)
                        <a href="{{ route($item['route']) }}" wire:navigate @click="sidebarOpen = false"
                            @if(request()->routeIs($item['route'] . '*')) aria-current="page" @endif
                            class="nav-link {{ request()->routeIs($item['route'] . '*') ? 'nav-link-active' : '' }}">
                            <svg class="h-[17px] w-[17px] shrink-0" fill="none" stroke="currentColor"
                                stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                <path d="{{ $item['icon'] }}" />
                            </svg>
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    @if (auth()->user()?->is_admin)
        <div class="px-3 pb-3">
            <a href="{{ url('/admin') }}"
                class="flex items-center gap-3 rounded-xl border border-white/15 bg-white/10 px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-white/20 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-300">
                <svg class="h-5 w-5 text-violet-300" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                </svg>
                Panel Admin
            </a>
        </div>
    @endif

    @auth
    <div class="border-t border-white/10 p-3">
        <div class="flex items-center gap-2 rounded-2xl border border-white/10 bg-white/5 p-2 transition hover:bg-white/10">
            <a href="{{ route('profile.edit') }}" wire:navigate
                class="flex min-w-0 flex-1 items-center gap-3 rounded-xl p-1 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-300"
                aria-label="Buka profil {{ auth()->user()->name }}">
                <div
                    class="grid h-9 w-9 shrink-0 place-items-center overflow-hidden rounded-full brand-gradient text-sm font-semibold text-white">
                    @if (auth()->user()->avatar_path)
                        <img src="{{ url('storage/'.auth()->user()->avatar_path) }}"
                            alt="" class="h-full w-full object-cover">
                    @else
                        {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-white">{{ auth()->user()->name ?? 'Tamu' }}</p>
                    <p class="truncate text-[11px] text-indigo-200/70">{{ auth()->user()->email ?? '' }}</p>
                </div>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-indigo-200/70 transition hover:bg-rose-500/15 hover:text-rose-300"
                    title="Keluar" type="submit" aria-label="Keluar">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                </button>
            </form>
        </div>
    </div>
    @else
        <div class="border-t border-white/10 p-3">
            <a href="{{ route('login') }}" class="btn-primary w-full">Masuk</a>
        </div>
    @endauth
</div>
