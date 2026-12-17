<div class="sk-recipe-layout cp-recipes space-y-5">
    <section class="sk-filter-panel card card-pad">
        <div class="grid gap-3 md:grid-cols-[1fr_auto_auto]">
            <div>
                <label for="recipe-search" class="label">Cari resep</label>
                <input id="recipe-search" type="search" wire:model.live.debounce.300ms="search" class="input"
                    placeholder="Nama atau deskripsi resep">
            </div>
            <div>
                <label for="recipe-difficulty" class="label">Tingkat kesulitan</label>
                <select id="recipe-difficulty" wire:model.live="difficulty" class="input">
                    <option value="all">Semua tingkat</option>
                    <option value="easy">Mudah</option>
                    <option value="medium">Sedang</option>
                    <option value="hard">Sulit</option>
                </select>
            </div>
            <div>
                <label for="recipe-sort" class="label">Urutkan</label>
                <select id="recipe-sort" wire:model.live="sort" class="input">
                    <option value="newest">Terbaru</option>
                    <option value="cost">Biaya terendah</option>
                </select>
            </div>
        </div>
    </section>

    @if ($recipes->isNotEmpty())
        <section class="sk-recipe-grid grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($recipes as $recipe)
                <button type="button" wire:key="recipe-{{ $recipe->id }}"
                    wire:click="openDetails({{ $recipe->id }})"
                    class="group overflow-hidden rounded-2xl border border-slate-200 bg-white text-left shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md">
                    <div class="relative aspect-[16/9] overflow-hidden bg-gradient-to-br from-cyan-100 via-indigo-50 to-white">
                        @if ($recipe->image_display_url)
                            <img src="{{ $recipe->image_display_url }}" alt="" loading="lazy" decoding="async"
                                class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                        @else
                            <div class="grid h-full place-items-center text-indigo-300">
                                <svg class="h-12 w-12" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 8c-2.2-2.2-6.5-1.6-6.5 2.4 0 3.4 6.5 8.1 6.5 8.1s6.5-4.7 6.5-8.1C18.5 6.4 14.2 5.8 12 8Z" />
                                </svg>
                            </div>
                        @endif
                    </div>
                    <div class="space-y-2 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <h2 class="font-semibold text-slate-900 group-hover:text-indigo-700">{{ $recipe->title }}</h2>
                            <span class="badge-neutral shrink-0">
                                {{ ['easy' => 'Mudah', 'medium' => 'Sedang', 'hard' => 'Sulit'][$recipe->difficulty] ?? 'Umum' }}
                            </span>
                        </div>
                        <p class="line-clamp-2 text-sm leading-6 text-slate-500">
                            {{ $recipe->description ?: 'Lihat bahan dan langkah memasak resep ini.' }}
                        </p>
                        <div class="flex flex-wrap gap-2 pt-1 text-xs text-slate-500">
                            @if ($recipe->cooking_time)
                                <span>{{ $recipe->cooking_time }} menit</span>
                            @endif
                            @if ($recipe->estimated_cost)
                                <span>· Rp {{ number_format((float) $recipe->estimated_cost, 0, ',', '.') }}</span>
                            @endif
                        </div>
                    </div>
                </button>
            @endforeach
        </section>

        <div>{{ $recipes->links() }}</div>
    @else
        <div class="card card-pad rounded-xl border-dashed text-center">
            <p class="font-medium text-slate-700">Resep tidak ditemukan</p>
            <p class="mt-1 text-sm text-slate-500">Coba kata kunci atau tingkat kesulitan lain.</p>
        </div>
    @endif
</div>
