<nav class="sk-mobile-nav" aria-label="Navigasi cepat seluler">
    @foreach ([['Beranda','dashboard','home'],['Keuangan','budgets.index','wallet'],['Jadwal','schedules.index','calendar'],['Hunian','rentals.index','key']] as [$label,$route,$icon])
        @php
            $active = $route === 'budgets.index'
                ? request()->routeIs('budgets.*', 'expenses.*', 'bills.*', 'reports.*')
                : ($route === 'schedules.index' ? request()->routeIs('schedules.*', 'tasks.*', 'reminders.*') : ($route === 'rentals.index' ? request()->routeIs('rentals.*') : request()->routeIs($route)));
        @endphp
        <a href="{{ route($route) }}" wire:navigate class="{{ $active ? 'is-active' : '' }}" @if(request()->routeIs($route)) aria-current="page" @elseif($active) aria-current="true" @endif>
            <x-ui-icon :name="$icon" size="22" /><span>{{ $label }}</span>
        </a>
    @endforeach
    <button type="button" @click="sidebarOpen = !sidebarOpen" :aria-expanded="sidebarOpen" aria-controls="sk-sidebar" @if(request()->routeIs('recipes.*', 'meals.*', 'inventory.*', 'shopping.*', 'chat.*', 'profile.*')) class="is-active" @endif><x-ui-icon name="menu" size="22" /><span>Menu</span></button>
</nav>
