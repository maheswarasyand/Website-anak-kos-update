<div class="sk-reminder-layout cp-reminders space-y-5">
    <div class="sk-metric-strip grid gap-4 sm:grid-cols-2">
        <div class="card card-pad">
            <p class="text-sm font-medium text-slate-500">Belum selesai</p>
            <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $pendingCount }}</p>
        </div>
        <div class="card card-pad">
            <p class="text-sm font-medium text-slate-500">Selesai</p>
            <p class="mt-2 text-3xl font-bold tracking-tight text-emerald-700">{{ $completedCount }}</p>
        </div>
    </div>

    <section class="card card-pad">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Daftar pengingat</h2>
                <p class="mt-1 text-sm text-slate-500">Pilih pengingat untuk mengubah detail atau menandainya selesai.</p>
            </div>
            <button type="button" wire:click="openCreate" class="btn-primary">Tambah pengingat</button>
        </div>

        <div class="space-y-3">
            @forelse ($reminders as $reminder)
                <article wire:key="reminder-{{ $reminder->id }}"
                    class="flex flex-col gap-3 rounded-2xl border border-slate-200 p-4 sm:flex-row sm:items-center">
                    <button type="button" wire:click="toggleCompleted({{ $reminder->id }})"
                        aria-label="{{ $reminder->is_completed ? 'Tandai belum selesai' : 'Tandai selesai' }}"
                        class="grid h-6 w-6 shrink-0 place-items-center rounded-full border {{ $reminder->is_completed ? 'border-emerald-500 bg-emerald-500 text-white' : 'border-slate-300 text-transparent hover:border-indigo-400' }}">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
                        </svg>
                    </button>
                    <button type="button" wire:click="openEdit({{ $reminder->id }})" class="min-w-0 flex-1 text-left">
                        <span class="block truncate font-semibold {{ $reminder->is_completed ? 'text-slate-400 line-through' : 'text-slate-900' }}">
                            {{ $reminder->title }}
                        </span>
                        <span class="mt-1 block text-sm text-slate-500">
                            {{ $reminder->reminder_time->translatedFormat('D, d M Y · H:i') }}
                        </span>
                        @if ($reminder->description)
                            <span class="mt-1 block text-sm text-slate-500">{{ $reminder->description }}</span>
                        @endif
                    </button>
                    <div class="flex items-center gap-2 sm:ml-auto">
                        <span class="{{ $reminder->is_completed ? 'badge-neutral' : ($reminder->reminder_time->isPast() ? 'badge-neutral' : 'badge-info') }}">
                            {{ $reminder->is_completed ? 'Selesai' : ($reminder->reminder_time->isPast() ? 'Terlewat' : 'Terjadwal') }}
                        </span>
                        <button type="button" wire:click="delete({{ $reminder->id }})"
                            wire:confirm="Hapus pengingat ini?" class="btn-danger btn-sm">Hapus</button>
                    </div>
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-slate-200 px-4 py-10 text-center">
                    <p class="font-medium text-slate-700">Belum ada pengingat</p>
                    <p class="mt-1 text-sm text-slate-500">Buat pengingat pertama agar tidak melewatkan hal penting.</p>
                </div>
            @endforelse
        </div>
    </section>
</div>
