@php
    $navGroups = [
        ['label'=>'Utama','items'=>[['label'=>'Beranda','route'=>'dashboard','icon'=>'home']]],
        ['label'=>'Hunian','items'=>[['label'=>'Sewa & pembayaran','route'=>'rentals.index','icon'=>'key']]],
        ['label'=>'Keuangan','items'=>[
            ['label'=>'Anggaran','route'=>'budgets.index','icon'=>'wallet'],['label'=>'Pengeluaran','route'=>'expenses.index','icon'=>'receipt'],['label'=>'Tagihan','route'=>'bills.index','icon'=>'bill'],['label'=>'Laporan','route'=>'reports.index','icon'=>'chart']]],
        ['label'=>'Tugas & agenda','items'=>[
            ['label'=>'Tugas','route'=>'tasks.index','icon'=>'task'],['label'=>'Jadwal','route'=>'schedules.index','icon'=>'calendar'],['label'=>'Pengingat','route'=>'reminders.index','icon'=>'bell']]],
        ['label'=>'Kebutuhan kos','items'=>[
            ['label'=>'Resep','route'=>'recipes.index','icon'=>'book'],['label'=>'Menu mingguan','route'=>'meals.index','icon'=>'calendar'],['label'=>'Daftar belanja','route'=>'shopping.index','icon'=>'cart'],['label'=>'Stok bahan','route'=>'inventory.index','icon'=>'cube']]],
        ['label'=>'Bantuan','items'=>[['label'=>'KostBot','route'=>'chat.index','icon'=>'chat']]],
    ];
@endphp

<div class="flex h-full flex-col">
    <div class="sk-sidebar-brand flex h-20 items-center gap-3 border-b border-white/10 px-5">
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-[16px] bg-white p-1 shadow-lg shadow-black/25"><img src="{{ asset('images/logo.png') }}" alt="" width="40" height="40" class="h-full w-full object-contain"></span>
        <div>
            <p class="text-base font-bold leading-none text-white">SmartKos</p>
            <p class="mt-1 text-[11px] font-medium tracking-[0.06em] text-cyan-100">Ruang harianmu</p>
        </div>
        <button class="sk-close-menu lg:hidden" type="button" @click="sidebarOpen = false" aria-label="Tutup menu"><x-ui-icon name="close" size="20" /></button>
    </div>

    <nav class="sk-nav flex-1 overflow-y-auto px-3 py-4" aria-label="Menu utama">
        @foreach ($navGroups as $group)
            <div class="sk-nav-group mb-5">
                <p class="mb-2 px-3 text-[10px] font-semibold uppercase tracking-[0.2em] text-indigo-300/70">{{ $group['label'] }}</p>
                <div class="space-y-1">
                    @foreach ($group['items'] as $item)
                        <a href="{{ route($item['route']) }}" wire:navigate @click="sidebarOpen = false"
                            @if((request()->routeIs($item['route']) || ($item['route'] === 'rentals.index' && request()->routeIs('rentals.create')))) aria-current="page" @endif
                            class="nav-link {{ (request()->routeIs($item['route']) || ($item['route'] === 'rentals.index' && request()->routeIs('rentals.create'))) ? 'nav-link-active' : '' }}">
                            <x-ui-icon :name="$item['icon']" size="18" class="shrink-0" />
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    @if (auth()->user()?->is_admin)
        <div class="sk-sidebar-admin px-3 pb-3">
            <a href="{{ url('/admin') }}"
                class="flex items-center gap-3 rounded-xl border border-white/15 bg-white/10 px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-white/20 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-300">
                <svg class="h-5 w-5 text-violet-300" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                </svg>
                Panel Admin
            </a>
            <a href="{{ route('rentals.manage') }}" class="nav-link mt-2"><x-ui-icon name="bill" /> Kelola sewa</a>
        </div>
    @endif

    @auth
    <a class="cloud-sidebar-promo" href="{{ route('rentals.index') }}" wire:navigate><span>Kos saya<small>Kelola hunian</small></span><img src="{{ asset('images/cloud-house.svg') }}" alt="" width="62" height="54"></a>
    <div class="sk-sidebar-footer border-t border-white/10 p-3">
        <div class="cloud-account-card">
            <a href="{{ route('profile.edit') }}" wire:navigate class="cloud-account-main" aria-label="Buka profil {{ auth()->user()->name }}">
                <x-user-avatar :user="auth()->user()" :size="36" />
                <div class="min-w-0 flex-1">
                    <p class="cloud-account-name" title="{{ auth()->user()->name }}">{{ \Illuminate\Support\Str::of(auth()->user()->name)->squish()->before(' ') }}</p>
                    <p class="cloud-account-caption">Profil akun</p>
                </div>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="cloud-account-form">
                @csrf
                <button class="cloud-account-logout" title="Keluar" type="submit" aria-label="Keluar dari akun">
                    <x-ui-icon name="logout" size="18" />
                    <span class="sr-only">Keluar</span>
                </button>
            </form>
        </div>
    </div>
    @else
        <div class="sk-sidebar-footer border-t border-white/10 p-3">
            <a href="{{ route('login') }}" class="btn-primary w-full">Masuk</a>
        </div>
    @endauth
</div>
