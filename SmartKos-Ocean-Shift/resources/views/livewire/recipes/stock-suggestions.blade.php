<div>
    @if ($suggestions->isNotEmpty())
        <section class="card card-pad" aria-label="Rekomendasi dari stokmu">
            <div class="mb-4">
                <h2 class="section-title">Bisa dimasak dari stokmu</h2>
                <p class="section-sub">KostBot mencocokkan resep dengan bahan di menu Persediaan.</p>
            </div>

            @if ($notice)
                <p class="mb-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ $notice }}</p>
            @endif

            <div class="grid gap-3 md:grid-cols-2">
                @foreach ($suggestions as $row)
                    <article wire:key="stock-recipe-{{ $row['recipe']->id }}" class="rounded-2xl border border-slate-200 bg-white p-4">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="text-sm font-semibold text-slate-900">{{ $row['recipe']->title }}</h3>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $row['percent'] === 100 ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                {{ $row['have'] }}/{{ $row['total'] }} bahan
                            </span>
                        </div>
                        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-gradient-to-r from-violet-500 to-emerald-500" style="width: {{ $row['percent'] }}%"></div>
                        </div>
                        @if ($row['missing'] === [])
                            <p class="mt-3 text-xs text-emerald-700">Semua bahan sudah ada. Siap dimasak!</p>
                        @else
                            <p class="mt-3 text-xs leading-5 text-slate-500">
                                Kurang: {{ collect($row['missing'])->pluck('name')->implode(', ') }}
                            </p>
                            <button type="button" wire:click="addMissing({{ $row['recipe']->id }})" class="btn-ghost btn-sm mt-2 !px-0 text-indigo-700">
                                Tambahkan ke daftar belanja
                            </button>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    @endif
</div>
