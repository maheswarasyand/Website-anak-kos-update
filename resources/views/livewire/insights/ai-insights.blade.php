<section class="sk-insight-panel card card-pad mb-6" aria-label="Insight KostBot">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="grid h-10 w-10 place-items-center rounded-xl brand-gradient text-white shadow-sm">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                </svg>
            </span>
            <div>
                <h2 class="section-title">Insight KostBot</h2>
                <p class="section-sub">Analisis otomatis dari anggaran dan agendamu.</p>
            </div>
        </div>
        <button type="button" wire:click="askAi" wire:loading.attr="disabled" wire:target="askAi" class="btn-secondary btn-sm">
            <span wire:loading.remove wire:target="askAi">Minta saran AI</span>
            <span wire:loading wire:target="askAi">KostBot sedang berpikir…</span>
        </button>
    </div>

    <label class="mb-4 flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-3">
        <input type="checkbox" wire:click="toggleDigest" @checked($digest) class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600">
        <span class="text-sm">
            <span class="block font-medium text-slate-800">Kirim ringkasan pagi ke email</span>
            <span class="block text-xs text-slate-500">Agenda, tugas, dan tagihan hari ini dikirim tiap pukul 07.00. Tidak dikirim jika harimu kosong.</span>
        </span>
    </label>

    @if ($aiText)
        <div class="mb-4 rounded-2xl border border-indigo-100 bg-indigo-50/70 p-4 text-sm leading-6 text-slate-700">
            <p class="mb-1 text-xs font-semibold text-indigo-700">Saran KostBot</p>
            <p class="whitespace-pre-wrap">{{ $aiText }}</p>
        </div>
    @endif

    @if ($notice)
        <p class="mb-4 rounded-2xl border border-amber-200 bg-amber-50 p-3 text-xs leading-5 text-amber-800" role="status">{{ $notice }}</p>
    @endif

    <div class="grid gap-5 lg:grid-cols-2">
        <div>
            <h3 class="mb-2 text-sm font-semibold text-slate-800">Keuangan bulan ini</h3>
            <ul class="space-y-2">
                @foreach ($finance as $item)
                    <li class="flex gap-3 rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $item['tone'] === 'warn' ? 'bg-amber-500' : ($item['tone'] === 'good' ? 'bg-emerald-500' : 'bg-violet-500') }}"></span>
                        <span class="text-sm leading-5 text-slate-600">
                            <span class="block font-semibold text-slate-800">{{ $item['title'] }}</span>
                            {{ $item['text'] }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>

        <div>
            <h3 class="mb-2 text-sm font-semibold text-slate-800">Rencana hari ini</h3>
            <p class="mb-2 text-xs text-slate-500">{{ $today['headline'] }}</p>
            <ul class="space-y-2">
                @forelse ($today['items'] as $item)
                    <li class="flex gap-3 rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $item['tone'] === 'warn' ? 'bg-amber-500' : 'bg-violet-500' }}"></span>
                        <span class="min-w-0 text-sm leading-5 text-slate-600">
                            <span class="block truncate font-semibold text-slate-800">{{ $item['title'] }}</span>
                            {{ $item['type'] }} · {{ $item['detail'] }}
                        </span>
                    </li>
                @empty
                    <li class="rounded-xl border border-dashed border-slate-200 p-4 text-center text-sm text-slate-500">Belum ada agenda untuk hari ini.</li>
                @endforelse
            </ul>
        </div>
    </div>
</section>
