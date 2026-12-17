<div class="sk-budget-layout cp-budget">
    <section class="sk-metric-strip grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Total anggaran" :value="'Rp '.number_format($totalAll, 0, ',', '.')" :icon="'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1'" tone="indigo" />
        <x-stat-card label="Total terpakai" :value="'Rp '.number_format($spentAll, 0, ',', '.')" :icon="'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2'" tone="rose" />
        <x-stat-card label="Sisa anggaran" :value="'Rp '.number_format(max(0, $totalAll - $spentAll), 0, ',', '.')" :icon="'M5 13l4 4L19 7'" tone="emerald" />
        <x-stat-card label="Periode dibuat" :value="$budgets->count().' bulan'" :icon="'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'" tone="amber" />
    </section>

    @if ($budgets->isNotEmpty())
        @php
            $chartData = $budgets
                ->take(6)
                ->reverse()
                ->map(fn ($budget) => [
                    'label' => \Carbon\Carbon::create()->month($budget->month)->translatedFormat('M').' '.$budget->year,
                    'value' => (float) $budget->total_budget,
                ])
                ->values()
                ->toArray();
        @endphp
        <section class="sk-budget-chart cp-budget-chart card card-pad">
            <div class="mb-4">
                <h2 class="font-semibold text-slate-900">Ringkasan anggaran</h2>
                <p class="mt-1 text-sm text-slate-500">Perbandingan nilai untuk beberapa periode terakhir.</p>
            </div>
            <x-bar-chart :data="$chartData" />
        </section>
    @endif

    <section class="sk-budget-records cp-budget-records card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 p-5 sm:p-6">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Anggaran bulanan</h2>
                <p class="mt-1 text-sm text-slate-500">Buat dan pantau anggaran untuk setiap bulan.</p>
            </div>
            <button type="button" wire:click="openCreate" class="btn-primary">Tambah anggaran</button>
        </div>

        @if ($budgets->isNotEmpty())
            <p class="sk-table-hint">Geser tabel ke samping untuk melihat semua kolom.</p>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] divide-y divide-slate-200 text-left">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Periode</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Anggaran</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Terpakai</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Sisa</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Target tabungan</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($budgets as $budget)
                            @php
                                $spent = (float) ($budget->expenses_sum_amount ?? 0);
                                $remaining = (float) $budget->total_budget - $spent;
                                $percentage = $budget->total_budget > 0
                                    ? min(100, ($spent / (float) $budget->total_budget) * 100)
                                    : 0;
                            @endphp
                            <tr wire:key="budget-{{ $budget->id }}">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-800">
                                        {{ \Carbon\Carbon::create()->month($budget->month)->translatedFormat('F') }}
                                        {{ $budget->year }}
                                    </p>
                                    <div class="mt-2 h-1.5 w-32 overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full bg-indigo-600" style="width: {{ $percentage }}%"></div>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-400">{{ round($percentage) }}% terpakai</p>
                                </td>
                                <td class="px-5 py-4 text-sm font-medium text-slate-800">
                                    Rp {{ number_format((float) $budget->total_budget, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 text-sm font-medium text-rose-600">
                                    Rp {{ number_format($spent, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 text-sm font-semibold {{ $remaining >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                    Rp {{ number_format($remaining, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-600">
                                    Rp {{ number_format((float) $budget->saving_target, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <div class="inline-flex gap-2">
                                        <button type="button" wire:click="openEdit({{ $budget->id }})"
                                            class="btn-secondary btn-sm">Ubah</button>
                                        <button type="button" wire:click="delete({{ $budget->id }})"
                                            wire:confirm="Hapus anggaran ini?" class="btn-danger btn-sm">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="border-t border-slate-100 px-5 py-10 text-center">
                <p class="font-medium text-slate-700">Belum ada anggaran</p>
                <p class="mt-1 text-sm text-slate-500">Buat anggaran pertama untuk mulai mencatat pengeluaranmu.</p>
            </div>
        @endif
    </section>
</div>
