<div class="sk-report-layout cp-reports space-y-5">
    {{-- Pemilih bulan dan unduhan --}}
    <section class="card card-pad">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-2">
                <button type="button" wire:click="previousMonth" class="btn-secondary btn-sm" aria-label="Bulan sebelumnya">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                </button>
                <div class="min-w-40 text-center">
                    <p class="text-lg font-bold tracking-tight text-slate-900">{{ $report['period_label'] }}</p>
                    <p class="text-xs text-slate-500">{{ $report['transaction_count'] }} transaksi</p>
                </div>
                <button type="button" wire:click="nextMonth" @disabled($isCurrentMonth) class="btn-secondary btn-sm disabled:opacity-40" aria-label="Bulan berikutnya">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                </button>
                @unless ($isCurrentMonth)
                    <button type="button" wire:click="thisMonth" class="btn-ghost btn-sm">Bulan ini</button>
                @endunless
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('reports.download', ['format' => 'pdf', 'bulan' => $month, 'tahun' => $year]) }}" class="btn-primary">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2" /></svg>
                    Unduh PDF
                </a>
                <a href="{{ route('reports.download', ['format' => 'xlsx', 'bulan' => $month, 'tahun' => $year]) }}" class="btn-secondary">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2" /></svg>
                    Unduh Excel
                </a>
            </div>
        </div>
    </section>

    {{-- Ringkasan --}}
    <div class="sk-metric-strip grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card card-pad">
            <p class="text-sm font-medium text-slate-500">Anggaran</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ $report['has_budget'] ? 'Rp '.number_format($report['budget_total'], 0, ',', '.') : 'Belum diatur' }}</p>
            @unless ($report['has_budget'])
                <a href="{{ route('budgets.index') }}" wire:navigate class="mt-1 inline-block text-xs font-semibold text-indigo-700 hover:underline">Atur anggaran</a>
            @endunless
        </div>
        <div class="card card-pad">
            <p class="text-sm font-medium text-slate-500">Pengeluaran</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Rp {{ number_format($report['total_spent'], 0, ',', '.') }}</p>
            @if ($report['change_percent'] !== null)
                <p class="mt-1 text-xs font-semibold {{ $report['change_percent'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                    {{ $report['change_percent'] > 0 ? 'Naik' : 'Turun' }} {{ number_format(abs($report['change_percent']), 1, ',', '.') }}% dari bulan lalu
                </p>
            @endif
        </div>
        <div class="card card-pad">
            <p class="text-sm font-medium text-slate-500">Sisa anggaran</p>
            <p class="mt-2 text-2xl font-bold tracking-tight {{ ($report['remaining'] ?? 0) < 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                {{ $report['remaining'] === null ? '-' : 'Rp '.number_format($report['remaining'], 0, ',', '.') }}
            </p>
        </div>
        <div class="card card-pad">
            <p class="text-sm font-medium text-slate-500">Rata-rata per hari</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Rp {{ number_format($report['daily_average'], 0, ',', '.') }}</p>
            @if ($report['busiest_day'])
                <p class="mt-1 text-xs text-slate-500">Terboros {{ $report['busiest_day']['date']->translatedFormat('d M') }}</p>
            @endif
        </div>
    </div>

    @if ($report['has_budget'] && $report['percent_used'] !== null)
        <section class="card card-pad" aria-label="Penggunaan anggaran">
            <div class="mb-2 flex items-center justify-between text-sm">
                <span class="font-semibold text-slate-800">Anggaran terpakai</span>
                <span class="font-bold {{ $report['percent_used'] > 100 ? 'text-rose-600' : 'text-slate-900' }}">{{ $report['percent_used'] }}%</span>
            </div>
            <div class="h-2.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow="{{ min(100, $report['percent_used']) }}" aria-valuemin="0" aria-valuemax="100">
                <div class="h-full rounded-full {{ $report['percent_used'] > 100 ? 'bg-rose-500' : 'brand-gradient' }}" style="width: {{ min(100, $report['percent_used']) }}%"></div>
            </div>
        </section>
    @endif

    <div class="grid gap-5 lg:grid-cols-5">
        {{-- Kategori --}}
        <section class="card card-pad lg:col-span-2">
            <h2 class="section-title">Per kategori</h2>
            <p class="section-sub">Ke mana uangmu paling banyak pergi.</p>

            @if ($report['categories'] === [])
                <x-empty-state title="Belum ada pengeluaran" message="Catat pengeluaran untuk melihat pembagian kategorinya." />
            @else
                <div class="mt-5 flex justify-center">
                    <div class="relative h-44 w-44 rounded-full" style="background: conic-gradient({{ $donut }})" role="img"
                        aria-label="Diagram lingkaran pengeluaran per kategori">
                        <div class="absolute inset-[22%] grid place-items-center rounded-full bg-white text-center">
                            <div>
                                <p class="text-[11px] text-slate-500">Total</p>
                                <p class="text-sm font-bold text-slate-900">Rp {{ number_format($report['total_spent'], 0, ',', '.') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
                <ul class="mt-5 space-y-3">
                    @foreach ($report['categories'] as $i => $category)
                        <li>
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <span class="flex min-w-0 items-center gap-2">
                                    <span class="h-2.5 w-2.5 shrink-0 rounded-sm" style="background: {{ $colors[$i % count($colors)] }}"></span>
                                    <span class="truncate font-medium text-slate-800">{{ $category['name'] }}</span>
                                </span>
                                <span class="shrink-0 text-slate-600">Rp {{ number_format($category['amount'], 0, ',', '.') }} <span class="text-xs text-slate-400">({{ number_format($category['percent'], 1, ',', '.') }}%)</span></span>
                            </div>
                            <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full" style="width: {{ min(100, $category['percent']) }}%; background: {{ $colors[$i % count($colors)] }}"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Harian dan terbesar --}}
        <div class="space-y-5 lg:col-span-3">
            <section class="card card-pad">
                <h2 class="section-title">Pengeluaran harian</h2>
                <p class="section-sub">Arahkan kursor ke batang untuk melihat nominalnya.</p>
                <div class="mt-5">
                    <x-bar-chart :data="$report['daily']" height="h-44" :show-values="false" :label-every="5" />
                </div>
            </section>

            <section class="card card-pad">
                <h2 class="section-title">Lima pengeluaran terbesar</h2>
                <ul class="mt-4 divide-y divide-slate-100">
                    @forelse ($report['top_expenses'] as $expense)
                        <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                            <span class="min-w-0">
                                <span class="block truncate font-medium text-slate-800">{{ $expense['description'] }}</span>
                                <span class="block text-xs text-slate-500">{{ $expense['category'] }} · {{ $expense['date']->translatedFormat('d M Y') }}</span>
                            </span>
                            <span class="shrink-0 font-bold text-slate-900">Rp {{ number_format($expense['amount'], 0, ',', '.') }}</span>
                        </li>
                    @empty
                        <li class="py-6 text-center text-sm text-slate-500">Belum ada pengeluaran.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>

    {{-- Tagihan --}}
    @if ($report['bills'] !== [])
        <section class="card card-pad">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="section-title">Tagihan bulan ini</h2>
                <a href="{{ route('bills.index') }}" wire:navigate class="text-xs font-semibold text-indigo-700 hover:underline">Kelola tagihan</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @foreach ($report['bills'] as $bill)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2.5 text-sm">
                        <span class="min-w-0">
                            <span class="block truncate font-medium text-slate-800">{{ $bill['title'] }}</span>
                            <span class="block text-xs text-slate-500">{{ $bill['category'] }} · {{ $bill['due_date']->translatedFormat('d M Y') }}</span>
                        </span>
                        <span class="flex items-center gap-3">
                            <span class="font-bold text-slate-900">Rp {{ number_format($bill['amount'], 0, ',', '.') }}</span>
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $bill['status'] === 'Lunas' ? 'bg-emerald-50 text-emerald-700' : ($bill['status'] === 'Terlambat' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">{{ $bill['status'] }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Rincian --}}
    <section class="card card-pad">
        <h2 class="section-title">Rincian pengeluaran</h2>
        <p class="sk-table-hint">Geser tabel ke samping untuk melihat semua kolom.</p>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[32rem] text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                        <th scope="col" class="py-2 pr-3 font-semibold">Tanggal</th>
                        <th scope="col" class="py-2 pr-3 font-semibold">Kategori</th>
                        <th scope="col" class="py-2 pr-3 font-semibold">Keterangan</th>
                        <th scope="col" class="py-2 text-right font-semibold">Jumlah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($report['expenses'] as $expense)
                        <tr>
                            <td class="whitespace-nowrap py-2 pr-3 text-slate-500">{{ $expense['date']->translatedFormat('d M Y') }}</td>
                            <td class="py-2 pr-3 text-slate-700">{{ $expense['category'] }}</td>
                            <td class="py-2 pr-3 text-slate-800">{{ $expense['description'] }}</td>
                            <td class="whitespace-nowrap py-2 text-right font-semibold text-slate-900">Rp {{ number_format($expense['amount'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-8 text-center text-slate-500">Belum ada pengeluaran pada bulan ini.</td></tr>
                    @endforelse
                </tbody>
                @if ($report['expenses'] !== [])
                    <tfoot>
                        <tr class="border-t-2 border-slate-200">
                            <td colspan="3" class="py-2.5 font-bold text-slate-900">Total</td>
                            <td class="py-2.5 text-right font-bold text-slate-900">Rp {{ number_format($report['total_spent'], 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </section>
</div>
