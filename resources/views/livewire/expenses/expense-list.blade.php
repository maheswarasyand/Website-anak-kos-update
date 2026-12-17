<div class="sk-expense-layout cp-expenses space-y-5">
    <section class="sk-filter-panel card card-pad">
        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label for="expense-month" class="label">Bulan</label>
                <select id="expense-month" wire:model.live="month" class="input">
                    @for ($monthOption = 1; $monthOption <= 12; $monthOption++)
                        <option value="{{ $monthOption }}">
                            {{ \Carbon\Carbon::create()->month($monthOption)->translatedFormat('F') }}
                        </option>
                    @endfor
                </select>
            </div>
            <div>
                <label for="expense-year" class="label">Tahun</label>
                <input id="expense-year" type="number" wire:model.blur="year" class="input w-32" min="2020" max="2100">
            </div>
            <button type="button" wire:click="openCreate" @disabled(!$budget) class="btn-primary sm:ml-auto">
                Catat pengeluaran
            </button>
        </div>

        @unless ($budget)
            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                Belum ada anggaran untuk periode ini.
                <a href="{{ route('budgets.index') }}" wire:navigate class="font-semibold underline">Buat anggaran dulu</a>
                agar pengeluaran dapat dicatat.
            </div>
        @endunless
    </section>

    @if ($budget)
        <section class="sk-metric-strip grid gap-4 sm:grid-cols-3">
            <x-stat-card label="Total pengeluaran" :value="'Rp '.number_format((float) $total, 0, ',', '.')" :icon="'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2-1.343 2-3 2'" tone="rose" />
            <x-stat-card label="Anggaran periode" :value="'Rp '.number_format((float) $budget->total_budget, 0, ',', '.')" :icon="'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2-1.343 2-3 2'" tone="indigo" />
            <x-stat-card label="Sisa anggaran" :value="'Rp '.number_format((float) $budget->total_budget - (float) $total, 0, ',', '.')" :icon="'M5 13l4 4L19 7'" tone="emerald" />
        </section>

        <div class="sk-expense-split grid gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(260px,1fr)]">
            <section class="card overflow-hidden">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 p-5">
                    <div>
                        <h2 class="font-semibold text-slate-900">Riwayat Pengeluaran</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ \Carbon\Carbon::create()->month($month)->translatedFormat('F') }} {{ $year }}
                        </p>
                    </div>
                    <span class="badge-neutral">{{ $expenses->count() }} transaksi</span>
                </div>

                @if ($expenses->isNotEmpty())
                    <p class="sk-table-hint">Geser tabel ke samping untuk melihat semua kolom.</p>
            <div class="overflow-x-auto">
                        <table class="w-full min-w-[640px] divide-y divide-slate-200 text-left">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal</th>
                                    <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Kategori</th>
                                    <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Deskripsi</th>
                                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Jumlah</th>
                                    <th class="px-5 py-3"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($expenses as $expense)
                                    <tr wire:key="expense-{{ $expense->id }}">
                                        <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-500">
                                            {{ $expense->expense_date->format('d M Y') }}
                                        </td>
                                        <td class="px-5 py-4"><span class="badge-info">{{ $expense->category }}</span></td>
                                        <td class="px-5 py-4 text-sm text-slate-600">{{ $expense->description ?: '—' }}</td>
                                        <td class="whitespace-nowrap px-5 py-4 text-right text-sm font-semibold text-rose-600">
                                            Rp {{ number_format((float) $expense->amount, 0, ',', '.') }}
                                        </td>
                                        <td class="px-5 py-4 text-right">
                                            <div class="inline-flex gap-2">
                                                <button type="button" wire:click="openEdit({{ $expense->id }})"
                                                    class="btn-secondary btn-sm">Ubah</button>
                                                <button type="button" wire:click="delete({{ $expense->id }})"
                                                    wire:confirm="Hapus pengeluaran ini?" class="btn-danger btn-sm">Hapus</button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="px-5 py-10 text-center">
                        <p class="font-medium text-slate-700">Belum ada pengeluaran</p>
                        <p class="mt-1 text-sm text-slate-500">Catat transaksi pertama untuk bulan ini.</p>
                    </div>
                @endif
            </section>

            <section class="card card-pad">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="font-semibold text-slate-900">Ringkasan kategori</h2>
                    <span class="badge-neutral">{{ $byCategory->count() }}</span>
                </div>
                @forelse ($byCategory as $category => $amount)
                    @php $percentage = $total > 0 ? ($amount / $total) * 100 : 0; @endphp
                    <div class="mb-4 last:mb-0">
                        <div class="mb-1.5 flex justify-between gap-2 text-sm">
                            <span class="font-medium text-slate-700">{{ $category }}</span>
                            <span class="font-semibold text-slate-500">Rp {{ number_format($amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-indigo-600" style="width: {{ $percentage }}%"></div>
                        </div>
                        <p class="mt-1 text-xs text-slate-400">{{ round($percentage) }}% dari total</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada pengeluaran pada periode ini.</p>
                @endforelse
            </section>
        </div>
    @endif
</div>
