@php
    $sections = [
        'Keuangan' => ['Anggaran'=>'budgets.index','Pengeluaran'=>'expenses.index','Tagihan'=>'bills.index','Laporan'=>'reports.index'],
        'Agenda' => ['Tugas'=>'tasks.index','Jadwal'=>'schedules.index','Pengingat'=>'reminders.index'],
        'Makanan & belanja' => ['Resep'=>'recipes.index','Menu mingguan'=>'meals.index','Persediaan'=>'inventory.index','Daftar belanja'=>'shopping.index'],
    ];
    $currentSection = collect($sections)->first(fn ($links) => in_array(request()->route()?->getName(), $links, true));
@endphp
@if ($currentSection && auth()->check())
    <nav class="sk-domain-tabs" aria-label="Menu terkait">
        @foreach ($currentSection as $label => $routeName)
            <a href="{{ route($routeName) }}" wire:navigate @if(request()->routeIs($routeName)) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
@endif
