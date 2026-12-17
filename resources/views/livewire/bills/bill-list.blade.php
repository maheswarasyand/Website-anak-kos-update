<div class="sk-bills-layout cp-bills space-y-5">
    <div class="sk-metric-strip grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card card-pad">
            <p class="text-sm font-medium text-slate-500">Belum dibayar</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Rp {{ number_format($unpaidTotal, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $unpaidCount }} tagihan</p>
        </div>
        <div class="card card-pad">
            <p class="text-sm font-medium text-slate-500">Terlambat</p>
            <p class="mt-2 text-3xl font-bold tracking-tight {{ $overdueCount > 0 ? 'text-rose-600' : 'text-slate-900' }}">{{ $overdueCount }}</p>
            <p class="mt-1 text-xs text-slate-500">Segera dilunasi</p>
        </div>
        <div class="card card-pad">
            <p class="text-sm font-medium text-slate-500">Jatuh tempo 7 hari</p>
            <p class="mt-2 text-3xl font-bold tracking-tight {{ $dueSoonCount > 0 ? 'text-amber-600' : 'text-slate-900' }}">{{ $dueSoonCount }}</p>
            <p class="mt-1 text-xs text-slate-500">Belum terlambat</p>
        </div>
        <div class="card card-pad">
            <p class="text-sm font-medium text-slate-500">Dibayar bulan ini</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-emerald-700">Rp {{ number_format($paidThisMonth, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500">Pembayaran yang sudah dicatat</p>
        </div>
    </div>

    <section class="card card-pad">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Daftar tagihan</h2>
                <p class="mt-1 text-sm text-slate-500">Tandai lunas dan pengeluaranmu otomatis tercatat. Tagihan rutin dibuat ulang tiap bulan.</p>
            </div>
            <button type="button" wire:click="openCreate" class="btn-primary">Tambah tagihan</button>
        </div>

        <div class="mb-4 flex flex-wrap gap-2" role="tablist" aria-label="Filter tagihan">
            @foreach (['belum' => 'Belum lunas', 'lunas' => 'Lunas', 'semua' => 'Semua'] as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $filter === $key ? 'true' : 'false' }}" wire:click="setFilter('{{ $key }}')"
                    class="rounded-full border px-3.5 py-1.5 text-xs font-semibold transition {{ $filter === $key ? 'border-indigo-300 bg-indigo-50 text-indigo-700' : 'border-slate-200 bg-white text-slate-600 hover:border-indigo-200' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        @if ($notice)
            <p class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ $notice }}</p>
        @endif

        <div class="space-y-3">
            @forelse ($bills as $bill)
                @php
                    $tone = $bill->isPaid() ? 'bg-emerald-50 text-emerald-700' : ($bill->isOverdue() ? 'bg-rose-50 text-rose-700' : ($bill->daysUntilDue() <= 3 ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600'));
                @endphp
                <article wire:key="bill-{{ $bill->id }}" class="flex flex-col gap-3 rounded-2xl border border-slate-200 p-4 sm:flex-row sm:items-center">
                    <button type="button" wire:click="togglePaid({{ $bill->id }})"
                        aria-label="{{ $bill->isPaid() ? 'Kembalikan ke belum lunas' : 'Tandai lunas' }}"
                        class="grid h-6 w-6 shrink-0 place-items-center rounded-full border {{ $bill->isPaid() ? 'border-emerald-500 bg-emerald-500 text-white' : 'border-slate-300 text-transparent hover:border-indigo-400' }}">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
                        </svg>
                    </button>
                    <button type="button" wire:click="openEdit({{ $bill->id }})" class="min-w-0 flex-1 text-left">
                        <span class="block truncate font-semibold {{ $bill->isPaid() ? 'text-slate-400 line-through' : 'text-slate-900' }}">{{ $bill->title }}</span>
                        <span class="mt-1 block text-sm text-slate-500">
                            {{ $bill->category }} · {{ $bill->due_date->translatedFormat('d M Y') }}
                            @if ($bill->is_recurring) · rutin bulanan @endif
                        </span>
                        @if ($bill->notes)
                            <span class="mt-1 block text-sm text-slate-500">{{ $bill->notes }}</span>
                        @endif
                    </button>
                    <div class="flex flex-wrap items-center gap-2 sm:ml-auto">
                        <span class="text-base font-bold tracking-tight text-slate-900">Rp {{ number_format($bill->amount, 0, ',', '.') }}</span>
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $tone }}">{{ $bill->due_label }}</span>
                        <button type="button" wire:click="delete({{ $bill->id }})" wire:confirm="Hapus tagihan ini?" class="btn-danger btn-sm">Hapus</button>
                    </div>
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-slate-200 px-4 py-10 text-center">
                    <p class="font-medium text-slate-700">{{ $filter === 'lunas' ? 'Belum ada tagihan lunas' : 'Tidak ada tagihan' }}</p>
                    <p class="mt-1 text-sm text-slate-500">Tambahkan sewa kos, listrik, atau internet agar tidak terlewat.</p>
                </div>
            @endforelse
        </div>
    </section>
</div>
