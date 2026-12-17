@php
    $tasks = $tasks ?? collect();

    $todoTasks = collect($tasks)
        ->filter(function ($task) {
            $status = strtolower($task->status ?? 'pending');

            return in_array($status, ['pending', 'todo', 'not_started'], true);
        })
        ->values();

    $inProgressTasks = collect($tasks)
        ->filter(function ($task) {
            $status = strtolower($task->status ?? 'pending');

            return in_array($status, ['in_progress', 'in-progress', 'doing', 'started'], true);
        })
        ->values();

    $completedTasks = collect($tasks)
        ->filter(function ($task) {
            $status = strtolower($task->status ?? 'pending');

            return in_array($status, ['completed', 'done', 'finished'], true);
        })
        ->values();
@endphp

<div class="sk-task-layout cp-tasks space-y-5">
    <div class="sk-task-hero cp-task-heading flex flex-col gap-4 rounded-3xl border border-indigo-100 bg-gradient-to-br from-white via-white to-indigo-50/80 p-6 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-8">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-indigo-600">Perencanaan</p>
            <h3 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Papan tugas</h3>
            <p class="mt-2 max-w-xl text-sm leading-6 text-slate-600">Atur tugas berdasarkan progres. Pilih tugas untuk mengubah statusnya.</p>
        </div>

        <button type="button" wire:click="openCreate" class="btn-primary shrink-0">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
            </svg>
            Tambah tugas
        </button>
    </div>

    <div class="sk-kanban grid items-start gap-5 xl:grid-cols-3">
        <section class="card card-pad min-h-64 bg-slate-50/70">
            <div class="mb-5 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="h-2.5 w-2.5 rounded-full bg-slate-400"></span>
                    <div>
                        <h4 class="text-base font-bold text-slate-900">Akan dikerjakan</h4>
                        <p class="mt-0.5 text-xs text-slate-500">Siap dimulai</p>
                    </div>
                </div>
                <span class="badge-neutral">{{ $todoTasks->count() }}</span>
            </div>

            <div class="space-y-3">
                @forelse ($todoTasks as $task)
                    <article wire:key="task-{{ $task->id }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold leading-5 text-slate-900">{{ $task->title ?? 'Tugas tanpa judul' }}</p>
                                @if (!empty($task->description))
                                    <p class="mt-2 line-clamp-2 text-sm leading-5 text-slate-500">{{ $task->description }}</p>
                                @endif
                            </div>
                            <span class="badge-neutral shrink-0">{{ $task->priority_label }}</span>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-xs text-slate-500">
                            <span>{{ $task->category ?? 'Umum' }}</span>
                            @if (!empty($task->due_date))
                                <span>Tenggat {{ \Carbon\Carbon::parse($task->due_date)->translatedFormat('d M') }}</span>
                            @endif
                        </div>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <button type="button" wire:click="changeStatus({{ $task->id }}, 'in_progress')"
                                class="btn-primary btn-sm">Mulai kerjakan</button>
                            <button type="button" wire:click="openEdit({{ $task->id }})"
                                class="btn-secondary btn-sm">Ubah</button>
                            <button type="button" wire:click="delete({{ $task->id }})"
                                wire:confirm="Hapus tugas ini?"
                                class="btn-danger btn-sm">Hapus</button>
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white/70 px-4 py-8 text-center">
                        <p class="text-sm font-semibold text-slate-700">Belum ada tugas yang menunggu</p>
                        <p class="mt-1 text-xs leading-5 text-slate-500">Semua beres untuk saat ini.</p>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="card card-pad min-h-64 border-indigo-100 bg-indigo-50/50">
            <div class="mb-5 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="h-2.5 w-2.5 rounded-full bg-indigo-500"></span>
                    <div>
                        <h4 class="text-base font-bold text-slate-900">Sedang dikerjakan</h4>
                        <p class="mt-0.5 text-xs text-slate-500">Sedang berjalan</p>
                    </div>
                </div>
                <span class="badge-neutral">{{ $inProgressTasks->count() }}</span>
            </div>

            <div class="space-y-3">
                @forelse ($inProgressTasks as $task)
                    <article wire:key="task-{{ $task->id }}" class="rounded-2xl border border-indigo-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-300 hover:shadow-md">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold leading-5 text-slate-900">{{ $task->title ?? 'Tugas tanpa judul' }}</p>
                                @if (!empty($task->description))
                                    <p class="mt-2 line-clamp-2 text-sm leading-5 text-slate-500">{{ $task->description }}</p>
                                @endif
                            </div>
                            <span class="badge-info shrink-0">Aktif</span>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-xs text-slate-500">
                            <span>{{ $task->category ?? 'Umum' }}</span>
                            @if (!empty($task->due_date))
                                <span>Tenggat {{ \Carbon\Carbon::parse($task->due_date)->translatedFormat('d M') }}</span>
                            @endif
                        </div>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <button type="button" wire:click="changeStatus({{ $task->id }}, 'completed')"
                                class="btn-primary btn-sm">Selesaikan</button>
                            <button type="button" wire:click="openEdit({{ $task->id }})"
                                class="btn-secondary btn-sm">Ubah</button>
                            <button type="button" wire:click="delete({{ $task->id }})"
                                wire:confirm="Hapus tugas ini?"
                                class="btn-danger btn-sm">Hapus</button>
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-indigo-200 bg-white/70 px-4 py-8 text-center">
                        <p class="text-sm font-semibold text-slate-700">Belum ada tugas yang sedang dikerjakan</p>
                        <p class="mt-1 text-xs leading-5 text-slate-500">Mulai satu tugas dari kolom di sebelah kiri.</p>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="card card-pad min-h-64 border-emerald-100 bg-emerald-50/40">
            <div class="mb-5 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                    <div>
                        <h4 class="text-base font-bold text-slate-900">Selesai</h4>
                        <p class="mt-0.5 text-xs text-slate-500">Pekerjaan yang sudah tuntas</p>
                    </div>
                </div>
                <span class="badge-neutral">{{ $completedTasks->count() }}</span>
            </div>

            <div class="space-y-3">
                @forelse ($completedTasks as $task)
                    <article wire:key="task-{{ $task->id }}" class="rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-md">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold leading-5 text-slate-900">{{ $task->title ?? 'Tugas tanpa judul' }}</p>
                                @if (!empty($task->description))
                                    <p class="mt-2 line-clamp-2 text-sm leading-5 text-slate-500">{{ $task->description }}</p>
                                @endif
                            </div>
                            <span class="inline-flex shrink-0 items-center rounded-full border border-emerald-100 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Selesai</span>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-xs text-slate-500">
                            <span>{{ $task->category ?? 'Umum' }}</span>
                            @if (!empty($task->due_date))
                                <span>Tenggat {{ \Carbon\Carbon::parse($task->due_date)->translatedFormat('d M') }}</span>
                            @endif
                        </div>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <button type="button" wire:click="changeStatus({{ $task->id }}, 'pending')"
                                class="btn-secondary btn-sm">Buka lagi</button>
                            <button type="button" wire:click="openEdit({{ $task->id }})"
                                class="btn-secondary btn-sm">Ubah</button>
                            <button type="button" wire:click="delete({{ $task->id }})"
                                wire:confirm="Hapus tugas ini?"
                                class="btn-danger btn-sm">Hapus</button>
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-emerald-200 bg-white/70 px-4 py-8 text-center">
                        <p class="text-sm font-semibold text-slate-700">Belum ada tugas yang selesai</p>
                        <p class="mt-1 text-xs leading-5 text-slate-500">Selesaikan satu tugas untuk mengisi kolom ini.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</div>
