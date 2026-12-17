<div class="sk-calendar-layout cp-calendar">
    <div class="sk-calendar-controls flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-indigo-600">Kalender mingguan</p>
            <h2 class="mt-1 text-xl font-bold tracking-tight text-slate-900">{{ $weekLabel }}</h2>
        </div>
        <div class="cp-week-nav" aria-label="Pilih minggu">
            <button type="button" wire:click="previousWeek" wire:loading.attr="disabled" @disabled($weekOffset <= -104) class="btn-secondary" aria-label="Minggu sebelumnya"><x-ui-icon name="arrow-left" /></button>
            <button type="button" wire:click="thisWeek" class="btn-secondary">Minggu ini</button>
            <button type="button" wire:click="nextWeek" wire:loading.attr="disabled" @disabled($weekOffset >= 104) class="btn-secondary" aria-label="Minggu berikutnya"><x-ui-icon name="arrow-right" /></button>
        </div>
        <button type="button" wire:click="openCreate" class="btn-primary">
            <x-ui-icon name="plus" size="18" />
            Tambah jadwal
        </button>
    </div>

    <section class="sk-week-grid grid gap-3 sm:grid-cols-2 lg:grid-cols-4 2xl:grid-cols-7">
        @foreach ($days as $index => $day)
            <article wire:key="schedule-day-{{ $day['date']->toDateString() }}"
                class="min-h-36 rounded-2xl border p-3 {{ $day['date']->isToday() ? 'border-indigo-200 bg-indigo-50/60 ring-1 ring-indigo-100' : 'border-slate-200 bg-white' }}">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        {{ ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'][$index] }}
                    </p>
                    <span class="grid h-7 w-7 place-items-center rounded-full text-sm font-bold {{ $day['date']->isToday() ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700' }}">
                        {{ $day['date']->format('d') }}
                    </span>
                </div>

                <div class="space-y-2">
                    @forelse ($day['schedules'] as $schedule)
                        <button type="button" wire:key="schedule-{{ $schedule->id }}"
                            wire:click="openEdit({{ $schedule->id }})"
                            class="block w-full rounded-xl border border-indigo-100 bg-indigo-50 px-2.5 py-2 text-left transition hover:border-indigo-300 hover:bg-indigo-100">
                            <span class="block truncate text-xs font-semibold text-indigo-900">{{ $schedule->title }}</span>
                            <span class="mt-0.5 block text-[11px] text-indigo-700">
                                {{ $schedule->start_time?->format('H:i') }}
                                @if ($schedule->end_time)
                                    - {{ $schedule->end_time->format('H:i') }}
                                @endif
                            </span>
                        </button>
                    @empty
                        <p class="py-2 text-center text-xs text-slate-400">Belum ada jadwal</p>
                    @endforelse
                </div>
            </article>
        @endforeach
    </section>

    <section class="sk-calendar-agenda card card-pad">
        <div class="mb-4 flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-indigo-600">Agenda</p>
                <h2 class="mt-1 text-lg font-semibold text-slate-900">Hari ini</h2>
            </div>
            <span class="badge-neutral">{{ $todaySchedules->count() }} kegiatan</span>
        </div>

        @forelse ($todaySchedules as $schedule)
            <button type="button" wire:key="today-schedule-{{ $schedule->id }}"
                wire:click="openEdit({{ $schedule->id }})"
                class="mb-2 flex w-full flex-col gap-1 rounded-xl border border-slate-200 p-3 text-left transition hover:border-indigo-200 hover:bg-indigo-50/50 sm:flex-row sm:items-center sm:justify-between">
                <span class="font-medium text-slate-800">{{ $schedule->title }}</span>
                <span class="text-sm text-slate-500">
                    {{ $schedule->start_time?->format('H:i') }}
                    @if ($schedule->end_time)
                        - {{ $schedule->end_time->format('H:i') }}
                    @endif
                </span>
            </button>
        @empty
            <div class="rounded-xl border border-dashed border-slate-200 px-4 py-8 text-center">
                <p class="font-medium text-slate-700">Belum ada agenda untuk hari ini</p>
                <p class="mt-1 text-sm text-slate-500">Tambahkan jadwal agar kegiatanmu mudah diingat.</p>
            </div>
        @endforelse
    </section>
</div>
