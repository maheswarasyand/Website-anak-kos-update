<div class="sk-inventory-layout cp-inventory space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm text-slate-500">Jumlah barang dan kondisi stok yang kamu simpan.</p>
        </div>
        <button type="button" wire:click="openCreate" class="btn-primary">Tambah stok</button>
    </div>

    <section class="sk-metric-strip grid gap-4 sm:grid-cols-3">
        <article class="card card-pad">
            <p class="text-sm font-medium text-slate-500">Total barang</p>
            <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $totalItems }}</p>
            <p class="mt-1 text-xs text-slate-500">Jenis barang dalam persediaan</p>
        </article>
        <article class="card card-pad">
            <p class="text-sm font-medium text-slate-500">Stok menipis</p>
            <p class="mt-2 text-3xl font-bold tracking-tight {{ $lowStockCount ? 'text-amber-600' : 'text-slate-900' }}">
                {{ $lowStockCount }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Barang pada atau di bawah batas minimum</p>
        </article>
        <article class="card card-pad">
            <p class="text-sm font-medium text-slate-500">Kondisi stok</p>
            <p class="mt-2 text-3xl font-bold tracking-tight text-emerald-700">{{ $healthPercentage }}%</p>
            <p class="mt-1 text-xs text-slate-500">Barang dengan stok mencukupi</p>
        </article>
    </section>

    <section class="card card-pad">
        <div class="mb-4">
            <h2 class="text-lg font-semibold text-slate-900">Daftar persediaan</h2>
            <p class="mt-1 text-sm text-slate-500">Klik barang untuk memperbarui stok dan tanggal kedaluwarsanya.</p>
        </div>

        @if ($items->isNotEmpty())
            <p class="sk-table-hint">Geser tabel ke samping untuk melihat semua kolom.</p>
            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="w-full min-w-[640px] divide-y divide-slate-200 text-left">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Barang</th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Stok</th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Minimum</th>
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Kedaluwarsa</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($items as $item)
                            <tr wire:key="inventory-{{ $item->id }}">
                                <td class="px-4 py-3">
                                    <button type="button" wire:click="openEdit({{ $item->id }})"
                                        class="font-semibold text-slate-800 hover:text-indigo-700">
                                        {{ $item->ingredient?->name ?? 'Bahan tidak tersedia' }}
                                    </button>
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-600">
                                    {{ rtrim(rtrim(number_format((float) $item->quantity, 2, ',', '.'), '0'), ',') }}
                                    {{ $item->ingredient?->unit }}
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-600">
                                    {{ rtrim(rtrim(number_format((float) $item->minimum_stock, 2, ',', '.'), '0'), ',') }}
                                    {{ $item->ingredient?->unit }}
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-600">
                                    {{ $item->expiry_date?->translatedFormat('d M Y') ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <span class="{{ $item->is_low_stock ? 'badge-warning' : 'badge-info' }}">
                                            {{ $item->is_low_stock ? 'Menipis' : 'Cukup' }}
                                        </span>
                                        <button type="button" wire:click="delete({{ $item->id }})"
                                            wire:confirm="Hapus barang ini dari persediaan?"
                                            class="btn-danger btn-sm">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="rounded-xl border border-dashed border-slate-200 px-4 py-10 text-center">
                <p class="font-medium text-slate-700">Persediaanmu masih kosong</p>
                <p class="mt-1 text-sm text-slate-500">Tambahkan stok pertama untuk mulai mencatat barang.</p>
            </div>
        @endif
    </section>
</div>
