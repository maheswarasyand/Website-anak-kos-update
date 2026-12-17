<div>
    @section('title', 'Beranda')
    @php
        $firstName = \Illuminate\Support\Str::of((string) auth()->user()->name)->before(' ')->toString();
        $budgetTotal = (float) ($currentBudget->total_budget ?? 0);
        $used = $budgetTotal > 0 ? max(0, round($totalSpent / $budgetTotal * 100)) : 0;
        $money = fn($value) => 'Rp '.number_format($value, 0, ',', '.');
        $housing = $activeRental ?? $latestRental;
        $apps = [['Anggaran','budgets.index','wallet','blue'],['Pengeluaran','expenses.index','receipt','aqua'],['Tagihan','bills.index','bill','sand'],['Tugas','tasks.index','task','blue'],['Jadwal','schedules.index','calendar','blue'],['Belanja','shopping.index','cart','sand'],['Resep','recipes.index','book','blue'],['KostBot','chat.index','chat','aqua']];
    @endphp
    <div class="cloud-board">
        <header class="cloud-greeting">
            <div><p class="cloud-overline">{{ now()->translatedFormat('l, d F Y') }}</p><h2>Halo, {{ $firstName ?: 'teman' }}! <span class="cloud-spark" aria-hidden="true"><svg viewBox="0 0 32 32" width="26" height="26"><path d="M16 1Q18 13 31 16Q18 19 16 31Q14 19 1 16Q14 13 16 1Z" fill="#ffca69" stroke="#b77b25" stroke-width=".8"/><path d="M16 5V27M5 16H27" stroke="#fff5d8" stroke-width="1.4"/></svg></span></h2><p>Semua yang perlu kamu tahu hari ini.</p></div>
            <button type="button" class="cloud-primary" wire:click="openMoneyForm" wire:loading.attr="disabled" wire:target="openMoneyForm"><x-ui-icon name="plus" size="18"/> {{ $currentBudget ? 'Catat pengeluaran' : 'Buat anggaran' }}</button>
        </header>

        <section class="cloud-vibes" aria-label="Highlight harian">
            <a class="cloud-vibe-card cloud-blue" href="{{ route('rentals.index') }}" wire:navigate>
                <span class="cloud-vibe-kicker">HUNIAN</span>
                <b>Sewa & pembayaran</b>
                <small>{{ $nextRentalInvoice ? 'Tagihan aktif '.($nextRentalInvoice->status === 'review' ? 'menunggu verifikasi' : 'jatuh tempo '.$nextRentalInvoice->due_date?->translatedFormat('d M')) : 'Pantau status pengajuan dan sewa di sini.' }}</small>
            </a>
            <a class="cloud-vibe-card cloud-sand" href="{{ route('tasks.index') }}" wire:navigate>
                <span class="cloud-vibe-kicker">FOCUS MODE</span>
                <b>{{ $pendingTasks }} tugas aktif</b>
                <small>{{ $pendingTasks ? 'Cek yang paling dekat tenggatnya.' : 'Lagi kosong, saat yang pas buat mulai rapi.' }}</small>
            </a>
            <a class="cloud-vibe-card cloud-aqua" href="{{ route('inventory.index') }}" wire:navigate>
                <span class="cloud-vibe-kicker">KITCHEN CHECK</span>
                <b>{{ $lowStockCount }} stok menipis</b>
                <small>{{ $lowStockCount ? 'Lanjutkan ke stok atau daftar belanja.' : 'Persediaan lagi aman buat sekarang.' }}</small>
            </a>
            <a class="cloud-vibe-card cloud-lilac" href="{{ route('chat.index') }}" wire:navigate>
                <span class="cloud-vibe-kicker">SMART HELP</span>
                <b>Tanya KostBot</b>
                <small>Buat ide menu, cek pengingat, atau bantu urusan kos lainnya.</small>
            </a>
        </section>

        <div class="cloud-layout">
            <section class="cloud-summary" aria-label="Ringkasan hari ini">
                @foreach([['Sisa anggaran',$currentBudget ? $money($remaining) : 'Belum diatur','wallet','blue','budgets.index',$currentBudget ? 'Bulan ini' : 'Buat anggaran'],['Pengeluaran',$money($totalSpent),'receipt','aqua','expenses.index','Bulan ini'],['Jadwal hari ini',$todayScheduleCount.' agenda','calendar','sand','schedules.index','Lihat jadwal']] as [$label,$value,$icon,$tone,$target,$detail])
                <a class="cloud-stat cloud-{{ $tone }}" href="{{ route($target) }}" wire:navigate><span class="cloud-stat-label"><span class="cloud-jewel"><x-ui-icon :name="$icon" size="17"/></span>{{ $label }}</span><strong>{{ $value }}</strong><span class="cloud-stat-bottom">{{ $detail }} <x-ui-icon name="arrow-right" size="17"/></span></a>
                @endforeach
            </section>
            <section class="cloud-home cloud-panel" aria-labelledby="cloud-home-title">
                <div class="cloud-home-copy"><span class="cloud-overline">Hunian</span><h3 id="cloud-home-title">Kos saya</h3><p>{{ $housing?->kos_name ?? 'Cek status sewa dan tagihan kosmu.' }}</p>@if($housing)<small>{{ \App\Models\Rental::LABELS[$housing->status] ?? $housing->status }} · {{ $housing->room_name }}</small>@endif<a class="cloud-primary" href="{{ route('rentals.index') }}" wire:navigate>Kelola sewa <x-ui-icon name="arrow-right" size="15"/></a></div>
                <img src="{{ asset('images/cloud-house.svg') }}" alt="" width="216" height="190" class="cloud-house-art">
                @if($nextRentalInvoice || $pendingRentals || $unpaidRentalInvoices)<div class="cloud-rent-detail">@if($nextRentalInvoice)<b>{{ $money($nextRentalInvoice->amount) }}</b><span>{{ $nextRentalInvoice->status === 'review' ? 'Menunggu verifikasi' : 'Jatuh tempo '.$nextRentalInvoice->due_date?->translatedFormat('d M Y') }}</span>@endif @if($pendingRentals)<span>{{ $pendingRentals }} pengajuan menunggu</span>@endif @if($unpaidRentalInvoices)<span>{{ $unpaidRentalInvoices }} tagihan sewa belum lunas</span>@endif</div>@endif
            </section>
            <section class="cloud-panel cloud-apps" aria-labelledby="cloud-app-title">
                <header class="cloud-section"><h3 id="cloud-app-title"><x-ui-icon name="grid" size="19"/> Aplikasi harian</h3><span class="cloud-caption">8 fitur utama</span></header>
                <div class="cloud-app-grid">@foreach($apps as [$label,$target,$icon,$tone])<a href="{{ route($target) }}" wire:navigate class="cloud-app cloud-{{ $tone }}"><span class="cloud-app-icon"><x-ui-icon :name="$icon" size="25"/></span><b>{{ $label }}</b><small>Buka fitur</small></a>@endforeach</div>
                <details class="cloud-more"><summary>Fitur lainnya <x-ui-icon name="chevron-down" size="16"/></summary><div>@foreach([['Laporan','reports.index','chart'],['Pengingat','reminders.index','bell'],['Menu mingguan','meals.index','calendar'],['Stok bahan','inventory.index','cube']] as [$label,$target,$icon])<a href="{{ route($target) }}" wire:navigate><x-ui-icon :name="$icon" size="18"/>{{ $label }}</a>@endforeach</div></details>
            </section>
            <div class="cloud-side-stack"><section class="cloud-panel cloud-today" aria-labelledby="cloud-today-title"><header class="cloud-section"><h3 id="cloud-today-title"><x-ui-icon name="calendar" size="18"/> Jadwal hari ini</h3><a href="{{ route('schedules.index') }}" wire:navigate class="cloud-link">Kalender <x-ui-icon name="arrow-right" size="14"/></a></header>
            @forelse($todaySchedules->take(4) as $schedule)<div class="cloud-row"><time>{{ $schedule->start_time->format('H:i') }}</time><div><b>{{ $schedule->title }}</b><small>{{ $schedule->category ?: 'Umum' }}</small></div></div>@empty<div class="cloud-empty"><img src="{{ asset('images/cloud-calendar.svg') }}" alt="" width="86" height="74"><b>Belum ada jadwal hari ini</b><a href="{{ route('schedules.index') }}" wire:navigate class="cloud-link">Buka kalender <x-ui-icon name="arrow-right" size="14"/></a></div>@endforelse</section><section class="cloud-panel cloud-reminders"><header class="cloud-section"><h3><x-ui-icon name="bell" size="18"/> Pengingat</h3><a href="{{ route('reminders.index') }}" wire:navigate class="cloud-link">Semua <x-ui-icon name="arrow-right" size="14"/></a></header>@forelse($upcomingReminders->take(3) as $reminder)<div class="cloud-row" wire:key="cloud-reminder-{{ $reminder->id }}"><button class="cloud-check" type="button" wire:click="completeReminder({{ $reminder->id }})" wire:loading.attr="disabled" wire:target="completeReminder" aria-label="Selesaikan pengingat {{ $reminder->title }}"><x-ui-icon name="check" size="15"/></button><div><b>{{ $reminder->title }}</b><small>{{ $reminder->reminder_time->translatedFormat('d M, H:i') }} @if($reminder->reminder_time->isPast()) · Sudah lewat @endif</small></div></div>@empty<p class="cloud-note"><x-ui-icon name="clock" size="19"/> Tidak ada pengingat aktif.</p>@endforelse @if(session('dashboard_reminder_done'))<p role="status" class="cloud-note">{{ session('dashboard_reminder_done') }}</p>@endif</section></div>
            <section class="cloud-panel cloud-money" aria-labelledby="cloud-money-title"><header class="cloud-section"><h3 id="cloud-money-title"><x-ui-icon name="wallet" size="19"/> Keuangan bulan ini</h3><a href="{{ route('reports.index') }}" wire:navigate class="cloud-link">Laporan <x-ui-icon name="arrow-right" size="14"/></a></header><div class="cloud-money-top"><div><span>Sisa anggaran</span><strong>{{ $currentBudget ? $money($remaining) : 'Belum diatur' }}</strong></div><span class="cloud-money-chip">{{ $currentBudget ? $used.'% terpakai' : 'Bulan ini' }}</span></div>@if($budgetTotal>0)<div class="cloud-meter" role="progressbar" aria-label="Anggaran terpakai" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ min(100,$used) }}" aria-valuetext="{{ $used }}% terpakai"><i style="width:{{ min(100,$used) }}%"></i></div>@else<p class="cloud-muted">Buat anggaran untuk mulai mencatat pengeluaran.</p>@endif @if($currentBudget && $totalSpent>$budgetTotal)<p class="cloud-warning">Melebihi anggaran {{ $money($totalSpent-$budgetTotal) }}</p>@endif<div class="cloud-money-details">@foreach([['Anggaran',$money($budgetTotal),'budgets.index'],['Pengeluaran',$money($totalSpent),'expenses.index'],['Tagihan pribadi',$money($unpaidTotal),'bills.index']] as [$label,$amount,$target])<a href="{{ route($target) }}" wire:navigate><span>{{ $label }}</span><b>{{ $amount }}</b></a>@endforeach</div><div class="cloud-chart"><h4>Pengeluaran 6 bulan terakhir</h4><x-bar-chart :data="$chartData" height="h-40" /></div></section>
            <div class="cloud-side-stack"><section class="cloud-panel cloud-tasks"><header class="cloud-section"><h3><x-ui-icon name="task" size="19"/> Tugas <span class="cloud-count">{{ $pendingTasks }}</span></h3><button class="cloud-link" type="button" wire:click="$dispatch('task-form-open')"><x-ui-icon name="plus" size="16"/> Tambah</button></header>@forelse($dashboardTasks as $task)<div class="cloud-row" wire:key="cloud-task-{{ $task->id }}"><button class="cloud-check" type="button" wire:click="completeTask({{ $task->id }})" wire:loading.attr="disabled" wire:target="completeTask" aria-label="Selesaikan {{ $task->title }}"><x-ui-icon name="check" size="15"/></button><div><b>{{ $task->title }}</b><small>{{ $task->due_date?->translatedFormat('d M, H:i') ?? 'Tanpa tenggat' }} @if($task->is_recurring) · Berulang @endif</small></div>@if($task->priority==='high')<span class="cloud-warning">Penting</span>@endif</div>@empty<p class="cloud-note">Belum ada tugas aktif.</p>@endforelse @if(session('dashboard_task_done'))<p role="status" class="cloud-note">{{ session('dashboard_task_done') }}</p>@endif<a class="cloud-link" href="{{ route('tasks.index') }}" wire:navigate>Lihat semua tugas <x-ui-icon name="arrow-right" size="14"/></a></section><section class="cloud-panel cloud-stock"><header class="cloud-section"><h3><x-ui-icon name="cube" size="18"/> Stok bahan</h3><a href="{{ route('inventory.index') }}" wire:navigate class="cloud-link">Kelola</a></header><p class="cloud-muted">{{ $lowStockCount }} bahan menipis</p>@forelse($lowStockItems->take(3) as $item)<div class="cloud-row"><div><b>{{ $item->ingredient?->name ?? 'Bahan' }}</b></div><strong>{{ (float)$item->quantity }} {{ $item->ingredient?->unit }}</strong></div>@empty<p class="cloud-note">Tidak ada stok yang terdeteksi menipis.</p>@endforelse<a class="cloud-link" href="{{ route('shopping.index') }}" wire:navigate>Daftar belanja <x-ui-icon name="arrow-right" size="14"/></a></section></div>
            <section class="cloud-panel cloud-history"><header class="cloud-section"><h3><x-ui-icon name="receipt" size="19"/> Transaksi terakhir</h3><a class="cloud-link" href="{{ route('expenses.index') }}" wire:navigate>Semua <x-ui-icon name="arrow-right" size="14"/></a></header>@forelse($latestExpenses as $expense)<div class="cloud-row"><div><b>{{ $expense->description ?: $expense->category }}</b><small>{{ $expense->expense_date?->translatedFormat('d M Y') }}</small></div><strong>{{ $money($expense->amount) }}</strong></div>@empty<p class="cloud-note">Belum ada transaksi.</p>@endforelse</section>
            <a class="cloud-bot cloud-panel" href="{{ route('chat.index') }}" wire:navigate><span class="cloud-jewel"><x-ui-icon name="chat" size="23"/></span><span><b>Tanya KostBot</b><small>Teman untuk urusan kosmu.</small></span><x-ui-icon name="arrow-right" size="17"/></a>
        </div>
    </div>
    <livewire:expenses.expense-form />
    <livewire:budgets.budget-form />
    <livewire:tasks.task-form />
</div>
