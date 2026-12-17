<div class="sk-meals-layout cp-meals space-y-5">
    {{-- Kontrol minggu dan anggaran --}}
    <section class="sk-meal-controls card card-pad">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="flex items-center gap-2">
                <button type="button" wire:click="previousWeek" class="btn-secondary btn-sm"
                    aria-label="Minggu sebelumnya">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                </button>
                <div class="min-w-44 text-center">
                    <p class="text-lg font-bold tracking-tight text-slate-900">{{ $weekLabel }}</p>
                    <p class="text-xs text-slate-500">{{ $totals['count'] }} dari {{ $slotCount }} menu terisi</p>
                </div>
                <button type="button" wire:click="nextWeek" class="btn-secondary btn-sm"
                    aria-label="Minggu berikutnya">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </button>
                @if ($weekOffset !== 0)
                    <button type="button" wire:click="thisWeek" class="btn-ghost btn-sm">Minggu ini</button>
                @endif
            </div>

            <div>
                <label for="budget-makan" class="label">Anggaran makan seminggu (Rp)</label>
                <input id="budget-makan" type="text" inputmode="numeric" wire:model.blur="budget" class="input w-52"
                    placeholder="Masukkan anggaran">
            </div>
        </div>

        <div class="mt-4 flex flex-wrap gap-2">
            <button type="button" wire:click="autoFill(false)" wire:loading.attr="disabled" class="btn-primary">Isi
                slot kosong otomatis</button>
            <button type="button" wire:click="autoFill(true)"
                wire:confirm="Semua menu minggu ini akan diganti. Lanjutkan?" class="btn-secondary">Susun ulang</button>
            <button type="button" wire:click="makeShoppingList" class="btn-secondary">Buat daftar belanja</button>
            <button type="button" wire:click="clearWeek" wire:confirm="Hapus semua menu minggu ini?"
                class="btn-ghost text-rose-600">Kosongkan</button>
        </div>

        @if ($notice)
            <p class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800"
                role="status">{{ $notice }}</p>
            @if ($generatedListId)
                <a href="{{ route('shopping.index', ['daftar' => $generatedListId]) }}" wire:navigate class="btn-secondary mt-2">Buka daftar belanja <x-ui-icon name="arrow-right" size="17" /></a>
            @endif
        @endif
    </section>

    {{-- Ringkasan biaya --}}
    <div class="sk-metric-strip grid gap-4 sm:grid-cols-3">
        <div class="card card-pad">
            <p class="text-sm font-medium text-slate-500">Estimasi biaya menu</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Rp
                {{ number_format($totals['total'], 0, ',', '.') }}</p>
        </div>
        <div class="card card-pad">
            <p class="text-sm font-medium text-slate-500">Anggaran makan</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Rp
                {{ number_format($budgetAmount, 0, ',', '.') }}</p>
        </div>
        <div class="card card-pad">
            <p class="text-sm font-medium text-slate-500">{{ $difference >= 0 ? 'Masih tersisa' : 'Melebihi anggaran' }}
            </p>
            <p
                class="mt-2 text-2xl font-bold tracking-tight {{ $difference >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                Rp {{ number_format(abs($difference), 0, ',', '.') }}</p>
        </div>
    </div>

    @if ($recipes->isEmpty())
        <x-empty-state title="Belum ada resep"
            message="Menu mingguan dibuat dari daftar resep. Minta admin menambahkan resep terlebih dahulu." />
    @endif

    {{-- Kalender menu --}}
    <div class="sk-meal-days grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        @foreach ($days as $day)
            <section wire:key="day-{{ $day['key'] }}"
                class="card card-pad {{ $day['today'] ? 'ring-2 ring-indigo-200' : '' }}"
                aria-label="Menu {{ $day['date']->translatedFormat('l, d F') }}">
                <div class="mb-3 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">{{ $day['date']->translatedFormat('l') }}</h3>
                        <p class="text-xs text-slate-500">{{ $day['date']->translatedFormat('d F') }}</p>
                    </div>
                    @if ($day['today'])
                        <span
                            class="rounded-full bg-indigo-50 px-2.5 py-1 text-[11px] font-semibold text-indigo-700">Hari
                            ini</span>
                    @endif
                </div>

                <div class="space-y-3">
                    @foreach ($day['cells'] as $cell)
                        @php $selectId = 'menu-'.$day['key'].'-'.$cell['slot']; @endphp
                        <div wire:key="cell-{{ $day['key'] }}-{{ $cell['slot'] }}">
                            <label for="{{ $selectId }}"
                                class="mb-1 block text-xs font-semibold text-slate-500">{{ $cell['label'] }}</label>
                            <select id="{{ $selectId }}" class="input !min-h-10 !py-2 text-sm"
                                wire:change="setRecipe('{{ $day['key'] }}', '{{ $cell['slot'] }}', $event.target.value)">
                                <option value="">Belum dipilih</option>
                                @foreach ($recipes as $recipe)
                                    <option value="{{ $recipe->id }}" @selected($cell['entry']?->recipe_id == $recipe->id)>
                                        {{ $recipe->title }} (Rp
                                        {{ number_format($recipe->estimated_cost, 0, ',', '.') }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                </div>

                <p class="mt-3 border-t border-slate-100 pt-2 text-right text-xs text-slate-500">
                    Total hari ini <span class="font-semibold text-slate-800">Rp
                        {{ number_format($day['total'], 0, ',', '.') }}</span>
                </p>
            </section>
        @endforeach
    </div>
</div>
