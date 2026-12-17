<nav class="sk-mobile-nav" aria-label="Navigasi cepat seluler">
    @foreach ([
        ['Beranda', 'dashboard', 'M3 10l9-7 9 7v10h-6v-6H9v6H3z'],
        ['Keuangan', 'budgets.index', 'M3 6h17v14H3zM3 6l14-3v3m-2 7h6v4h-6z'],
        ['Jadwal', 'schedules.index', 'M5 5h14a2 2 0 0 1 2 2v13H3V7a2 2 0 0 1 2-2zM7 3v4m10-4v4M3 10h18'],
        ['KostBot', 'chat.index', 'M21 11a8 8 0 0 1-8 8H8l-5 3 1-6a8 8 0 1 1 17-5zM8 11h.01M12 11h.01M16 11h.01'],
    ] as [$label, $route, $path])
        @php
            $active = $route === 'budgets.index'
                ? request()->routeIs('budgets.*', 'expenses.*', 'bills.*', 'reports.*')
                : ($route === 'schedules.index' ? request()->routeIs('schedules.*', 'tasks.*', 'reminders.*') : request()->routeIs($route));
        @endphp
        <a href="{{ route($route) }}" wire:navigate class="{{ $active ? 'is-active' : '' }}" @if(request()->routeIs($route)) aria-current="page" @elseif($active) aria-current="true" @endif>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}"/></svg><span>{{ $label }}</span>
        </a>
    @endforeach
    <button type="button" @click="sidebarOpen = !sidebarOpen" :aria-expanded="sidebarOpen" aria-controls="sk-sidebar"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg><span>Menu</span></button>
</nav>
