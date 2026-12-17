<div class="space-y-5">
    {{-- Pencarian dan filter --}}
    <section class="card card-pad" aria-label="Cari kos">
        <form wire:submit="applySmartQuery" class="mb-4 rounded-2xl border border-indigo-100 bg-gradient-to-r from-indigo-50 to-violet-50 p-3">
            <label for="smart-query" class="mb-1 block text-xs font-semibold text-indigo-800">Cari dengan kalimat (pintar)</label>
            <div class="flex gap-2">
                <input id="smart-query" type="text" wire:model="smartQuery" maxlength="200"
                    placeholder="Contoh: kos putri dekat kampus ada AC maksimal 1,5 juta" class="input flex-1">
                <button type="submit" class="btn-primary shrink-0">Cari</button>
            </div>
            @if ($smartSummary !== '')
                <p class="mt-2 text-xs text-indigo-800" role="status">KostBot memahami: {{ $smartSummary }}</p>
            @endif
        </form>

        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-5">
            <div class="md:col-span-2">
                <label for="cari-kos" class="label">Cari kos</label>
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                        fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="11" cy="11" r="6"></circle>
                        <path d="M16 16l5 5"></path>
                    </svg>
                    <input id="cari-kos" type="search" wire:model.live.debounce.400ms="search" maxlength="100"
                        placeholder="Nama kos, daerah, atau alamat…" class="input pl-9">
                </div>
            </div>
            <div>
                <label for="filter-daerah" class="label">Daerah</label>
                <select id="filter-daerah" wire:model.live="area" class="input">
                    <option value="">Semua daerah</option>
                    @foreach ($areas as $areaName)
                        <option value="{{ $areaName }}">{{ $areaName }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-harga" class="label">Harga per bulan</label>
                <select id="filter-harga" wire:model.live="maxPrice" class="input">
                    <option value="0">Semua harga</option>
                    @if ($maxPrice > 0 && ! array_key_exists($maxPrice, $priceOptions))
                        <option value="{{ $maxPrice }}">Sampai Rp {{ number_format($maxPrice, 0, ',', '.') }}</option>
                    @endif
                    @foreach ($priceOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-tipe" class="label">Tipe kos</label>
                <select id="filter-tipe" wire:model.live="gender" class="input">
                    <option value="">Semua tipe</option>
                    <option value="putra">Putra</option>
                    <option value="putri">Putri</option>
                    <option value="campur">Campur</option>
                </select>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-2">
            @php
                $chipClass = 'inline-flex cursor-pointer items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:border-indigo-200 has-[:checked]:border-indigo-300 has-[:checked]:bg-indigo-50 has-[:checked]:text-indigo-700 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-indigo-600';
            @endphp

            <label class="{{ $chipClass }}">
                <input type="checkbox" wire:model.live="onlyAvailable" class="sr-only">
                Hanya yang tersedia
            </label>
            @foreach (['ac' => 'AC', 'kamar_mandi_dalam' => 'Kamar mandi dalam', 'wifi' => 'Wi-Fi', 'meja' => 'Meja & kursi'] as $key => $label)
                <label class="{{ $chipClass }}">
                    <input type="checkbox" wire:model.live="facilities" value="{{ $key }}" class="sr-only">
                    {{ $label }}
                </label>
            @endforeach

            <div class="ml-auto flex items-center gap-2">
                <label for="urutkan" class="sr-only">Urutkan</label>
                <select id="urutkan" wire:model.live="sort" class="input !min-h-9 !py-1.5 text-xs">
                    <option value="jarak">Terdekat dari {{ $campus['name'] }}</option>
                    <option value="termurah">Harga termurah</option>
                    <option value="termahal">Harga termahal</option>
                </select>
                <button type="button" wire:click="resetFilters" class="btn-ghost btn-sm">Reset</button>
            </div>
        </div>

        <p class="mt-3 text-xs text-slate-500" aria-live="polite">
            {{ $results->total() }} dari {{ $totalKos }} kos ditemukan
            @if ($area !== '')
                di daerah <span class="font-semibold text-slate-700">{{ $area }}</span>
            @endif
        </p>
    </section>

    <div class="grid gap-5 lg:grid-cols-3">
        {{-- Daftar hasil --}}
        <div class="space-y-3 lg:max-h-[52rem] lg:overflow-y-auto lg:pr-1">
            @forelse ($results as $row)
                @php $kos = $row['kos']; @endphp
                <button type="button" wire:key="kos-{{ $kos->id }}" wire:click="selectKos({{ $kos->id }})"
                    class="card block w-full p-4 text-left transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 {{ $selected && $selected['kos']->id === $kos->id ? '!border-indigo-300 ring-2 ring-indigo-100' : '' }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $kos->name }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $kos->area }} · {{ $kos->city }}</p>
                        </div>
                        <span class="shrink-0 rounded-full bg-indigo-50 px-2.5 py-1 text-[11px] font-semibold text-indigo-700">{{ $kos->gender_label }}</span>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                        @if ($row['distance'] !== null)
                            <span>± {{ number_format($row['distance'], 1, ',', '.') }} km dari kampus</span>
                        @endif
                        <span class="font-semibold text-slate-800">
                            @if ($row['min_price'])
                                Mulai Rp {{ number_format($row['min_price'], 0, ',', '.') }}
                            @else
                                Harga belum diisi
                            @endif
                        </span>
                    </div>
                    <p class="mt-2 text-xs">
                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 font-semibold {{ $row['available'] > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                            {{ $row['available'] }} dari {{ $row['total'] }} kamar tersedia
                        </span>
                    </p>
                </button>
            @empty
                <x-empty-state title="Kos tidak ditemukan" message="Coba ubah kata kunci atau longgarkan filter yang aktif." />
            @endforelse
            @if ($results->hasPages())
                @php
                    $visiblePageCount = 5;
                    $startPage = max(1, min($results->currentPage() - 2, $results->lastPage() - $visiblePageCount + 1));
                    $endPage = min($results->lastPage(), $startPage + $visiblePageCount - 1);
                @endphp
                <nav class="flex flex-wrap items-center justify-center gap-1" aria-label="Navigasi halaman kos">
                    <button type="button" wire:click="previousPage" @disabled($results->onFirstPage())
                        aria-label="Halaman sebelumnya"
                        class="grid h-10 w-10 place-items-center rounded-lg border border-slate-200 bg-white text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 disabled:cursor-not-allowed disabled:opacity-40">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6" />
                        </svg>
                    </button>
                    @foreach (range($startPage, $endPage) as $pageNumber)
                        <button type="button" wire:click="gotoPage({{ $pageNumber }})"
                            @if ($pageNumber === $results->currentPage()) aria-current="page" @endif
                            class="grid h-10 min-w-10 place-items-center rounded-lg border px-2 text-sm font-semibold transition {{ $pageNumber === $results->currentPage() ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-200 bg-white text-slate-700 hover:border-indigo-300 hover:bg-indigo-50' }}">
                            {{ $pageNumber }}
                        </button>
                    @endforeach
                    <button type="button" wire:click="nextPage" @disabled(! $results->hasMorePages())
                        aria-label="Halaman berikutnya"
                        class="grid h-10 w-10 place-items-center rounded-lg border border-slate-200 bg-white text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 disabled:cursor-not-allowed disabled:opacity-40">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6" />
                        </svg>
                    </button>
                </nav>
            @endif
        </div>

        {{-- Detail kos dan 3D --}}
        <div class="space-y-4 lg:col-span-2">
            @if ($selected)
                @php
                    $kos = $selected['kos'];
                    $waNumber = $kos->whatsappNumber();
                    $mapUrl = $kos->latitude !== null && $kos->longitude !== null
                        ? 'https://www.google.com/maps/search/?api=1&query=' . $kos->latitude . ',' . $kos->longitude
                        : null;
                @endphp

                <section class="card card-pad">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-lg font-bold text-slate-900">{{ $kos->name }}</h2>
                            <p class="mt-1 text-sm text-slate-500">{{ $kos->address ?: $kos->area . ', ' . $kos->city }}</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if ($waNumber)
                                <a href="https://wa.me/{{ $waNumber }}?text={{ urlencode('Halo, saya tertarik dengan ' . $kos->name . '.') }}"
                                    target="_blank" rel="noopener noreferrer" class="btn-primary btn-sm">Hubungi via WhatsApp</a>
                            @endif
                            @if ($mapUrl)
                                <a href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer" class="btn-secondary btn-sm">Lihat di peta</a>
                            @endif
                        </div>
                    </div>
                    @if ($kos->description)
                        <p class="mt-3 text-sm leading-6 text-slate-600">{{ $kos->description }}</p>
                    @endif
                </section>

                @if (count($viewerRooms) === 0)
                    <x-empty-state title="Belum ada kamar" message="Admin belum menambahkan kamar untuk kos ini." />
                @else
                    <div wire:key="stage-{{ $stageKey }}" wire:ignore class="space-y-4"
                        x-data="{
                            mode: 'loading',
                            roomId: null,
                            hoverId: null,
                            rooms: {{ Js::from($viewerRooms) }},
                            labels: {{ Js::from($facilityLabels) }},
                            wa: {{ Js::from($waNumber) }},
                            kosName: {{ Js::from($kos->name) }},
                            get room() { return this.rooms.find((item) => item.id === this.roomId) ?? null; },
                            get hovered() { return this.rooms.find((item) => item.id === this.hoverId) ?? null; },
                            get statusText() {
                                if (this.mode === 'entering') return 'Menuju ' + (this.room?.name ?? 'kamar') + '…';
                                if (this.mode === 'inside') return 'Di dalam ' + (this.room?.name ?? 'kamar');
                                if (this.mode === 'leaving') return 'Keluar dari kamar…';
                                return 'Klik sebuah kamar untuk masuk';
                            },
                            money(value) {
                                return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value ?? 0);
                            },
                            waLink(item) {
                                if (!this.wa || !item) return null;
                                return 'https://wa.me/' + this.wa + '?text=' + encodeURIComponent('Halo, saya tertarik dengan ' + item.name + ' di ' + this.kosName + '.');
                            },
                            sync() {
                                const viewer = this.$refs.viewer;
                                if (viewer && viewer.dataset.mode) {
                                    this.mode = viewer.dataset.mode;
                                    this.roomId = viewer.dataset.roomId || null;
                                    this.hoverId = viewer.dataset.hoverId || null;
                                }
                            },
                            init() {
                                let tries = 0;
                                const timer = setInterval(() => {
                                    this.sync();
                                    tries += 1;
                                    if (this.mode !== 'loading') { clearInterval(timer); }
                                    else if (tries > 60) { this.mode = 'error'; clearInterval(timer); }
                                }, 250);
                                this.sync();
                            },
                        }"
                        @kos-state.window="mode = $event.detail.mode; roomId = $event.detail.roomId ?? null; hoverId = $event.detail.hoverId ?? null">

                        <div class="relative h-[26rem] overflow-hidden rounded-3xl border border-slate-200 bg-gradient-to-b from-violet-100 via-violet-50 to-white shadow-sm sm:h-[32rem]">
                            <kos-viewer x-ref="viewer" data-rooms="{{ json_encode($viewerRooms) }}" class="absolute inset-0 block"></kos-viewer>

                            <div x-show="mode === 'loading'" class="absolute inset-0 grid place-items-center bg-white/70 backdrop-blur-sm">
                                <div class="flex items-center gap-3 rounded-2xl bg-white px-5 py-3 text-sm font-medium text-slate-600 shadow-lg">
                                    <span class="h-4 w-4 animate-spin rounded-full border-2 border-indigo-200 border-t-indigo-600"></span>
                                    Memuat gedung 3D…
                                </div>
                            </div>

                            <div x-show="mode === 'error'" x-cloak class="absolute inset-0 grid place-items-center bg-white p-6 text-center">
                                <div class="max-w-sm">
                                    <p class="text-base font-semibold text-slate-800">Tampilan 3D tidak bisa dimuat</p>
                                    <p class="mt-2 text-sm leading-6 text-slate-500">Perangkat atau browsermu belum mendukung WebGL. Kamu tetap bisa melihat detail semua kamar di daftar di bawah.</p>
                                </div>
                            </div>

                            <div x-show="mode !== 'loading' && mode !== 'error'" x-cloak
                                class="pointer-events-none absolute left-3 top-3 max-w-[70%] rounded-full bg-white/90 px-3.5 py-1.5 text-xs font-semibold text-indigo-800 shadow-sm ring-1 ring-slate-200 backdrop-blur">
                                <span x-text="statusText"></span>
                            </div>

                            <button type="button" x-show="mode === 'inside' || mode === 'entering'" x-cloak @click="$dispatch('kos-exit')"
                                class="btn-primary absolute right-3 top-3 !min-h-9 !px-3.5 !py-1.5">Keluar kamar</button>

                            <div x-show="mode === 'overview' && hovered" x-cloak
                                class="pointer-events-none absolute bottom-3 left-3 rounded-2xl bg-white/95 px-4 py-2.5 text-sm shadow-lg ring-1 ring-slate-200 backdrop-blur">
                                <p class="font-semibold text-slate-800" x-text="hovered?.name"></p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    <span x-text="hovered?.status === 'terisi' ? 'Terisi' : 'Tersedia'"></span>
                                    · <span x-text="money(hovered?.price)"></span>/bulan
                                </p>
                            </div>

                            <p x-show="mode === 'inside'" x-cloak
                                class="pointer-events-none absolute bottom-3 left-1/2 w-[calc(100%-1.5rem)] max-w-md -translate-x-1/2 rounded-full bg-slate-900/70 px-4 py-2 text-center text-xs text-white backdrop-blur">
                                Geser untuk menoleh · W A S D atau tombol panah untuk berjalan
                            </p>

                            <div x-show="mode === 'inside'" x-cloak
                                class="absolute bottom-14 left-3 hidden grid-cols-3 gap-1.5 [@media(pointer:coarse)]:grid" aria-label="Kontrol jalan">
                                @foreach ([
                                    ['forward', 'Maju', 'col-start-2 row-start-1', 'M5 15l7-7 7 7'],
                                    ['left', 'Geser kiri', 'col-start-1 row-start-2', 'M15 19l-7-7 7-7'],
                                    ['back', 'Mundur', 'col-start-2 row-start-2', 'M19 9l-7 7-7-7'],
                                    ['right', 'Geser kanan', 'col-start-3 row-start-2', 'M9 5l7 7-7 7'],
                                ] as [$dir, $dirLabel, $place, $path])
                                    <button type="button" aria-label="{{ $dirLabel }}"
                                        @pointerdown.prevent="$dispatch('kos-move', { dir: '{{ $dir }}', on: true })"
                                        @pointerup="$dispatch('kos-move', { dir: '{{ $dir }}', on: false })"
                                        @pointerleave="$dispatch('kos-move', { dir: '{{ $dir }}', on: false })"
                                        @pointercancel="$dispatch('kos-move', { dir: '{{ $dir }}', on: false })"
                                        class="{{ $place }} grid h-12 w-12 select-none place-items-center rounded-xl bg-white/90 text-indigo-700 shadow-md ring-1 ring-slate-200 active:bg-indigo-50">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}" />
                                        </svg>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <p class="text-xs leading-5 text-slate-500">
                            Putar gedung dengan menggeser, perbesar dengan scroll atau cubit. Klik sebuah kamar untuk berjalan masuk lewat pintunya.
                        </p>

                        <div class="grid gap-4 xl:grid-cols-2">
                            {{-- Detail kamar terpilih --}}
                            <div x-show="room" x-cloak class="card card-pad xl:order-2">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <h3 class="section-title" x-text="room?.name"></h3>
                                        <p class="section-sub">Lantai <span x-text="room?.floor"></span> · <span x-text="room?.size"></span></p>
                                    </div>
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold ring-1"
                                        :class="room?.status === 'terisi' ? 'bg-rose-50 text-rose-700 ring-rose-200' : 'bg-emerald-50 text-emerald-700 ring-emerald-200'"
                                        x-text="room?.status === 'terisi' ? 'Terisi' : 'Tersedia'"></span>
                                </div>
                                <p class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                                    <span x-text="money(room?.price)"></span><span class="text-sm font-medium text-slate-500"> / bulan</span>
                                </p>
                                <p class="mt-2 text-sm leading-6 text-slate-600" x-text="room?.description"></p>
                                <div class="mt-3 flex flex-wrap gap-1.5">
                                    <template x-for="key in (room?.facilities ?? [])" :key="key">
                                        <span class="rounded-full border border-indigo-100 bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700"
                                            x-text="labels[key] ?? key"></span>
                                    </template>
                                </div>
                                <div class="mt-4 flex flex-wrap gap-2">
                                    <button type="button" class="btn-primary" x-show="mode === 'inside'" @click="$dispatch('kos-exit')">Keluar kamar</button>
                                    <a class="btn-primary" x-show="room && room.status === 'tersedia' && waLink(room)" :href="waLink(room)"
                                        target="_blank" rel="noopener noreferrer">Tanya kamar ini</a>
                                    <button type="button" class="btn-secondary" @click="$dispatch('kostbot-open')">Tanya KostBot</button>
                                </div>
                            </div>

                            {{-- Daftar kamar --}}
                            <div class="card card-pad xl:order-1">
                                <div class="mb-3">
                                    <h3 class="section-title">Pilih kamar</h3>
                                    <p class="section-sub">
                                        {{ collect($viewerRooms)->where('status', 'tersedia')->count() }} dari {{ count($viewerRooms) }} kamar tersedia
                                    </p>
                                </div>
                                <div class="space-y-2">
                                    @foreach ($viewerRooms as $roomItem)
                                        <button type="button" @click="$dispatch('kos-goto', { id: '{{ $roomItem['id'] }}' })"
                                            :class="roomId === '{{ $roomItem['id'] }}' ? 'border-indigo-300 bg-indigo-50' : 'border-slate-200 bg-white hover:border-indigo-200 hover:bg-slate-50'"
                                            class="flex w-full items-center gap-3 rounded-2xl border p-3 text-left transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 {{ $roomItem['match'] ? '' : 'opacity-55' }}">
                                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-indigo-600 to-violet-500 text-xs font-bold text-white">{{ \Illuminate\Support\Str::limit($roomItem['name'], 5, '') }}</span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate text-sm font-semibold text-slate-800">{{ $roomItem['name'] }}</span>
                                                <span class="block text-xs text-slate-500">
                                                    Lantai {{ $roomItem['floor'] }} · {{ $roomItem['size'] }}
                                                    @unless ($roomItem['match'])
                                                        · tidak sesuai filter
                                                    @endunless
                                                </span>
                                            </span>
                                            <span class="shrink-0 text-right">
                                                <span class="block text-sm font-semibold text-slate-800">Rp {{ number_format($roomItem['price'], 0, ',', '.') }}</span>
                                                <span class="mt-0.5 inline-block rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $roomItem['status'] === 'terisi' ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' }}">
                                                    {{ $roomItem['status'] === 'terisi' ? 'Terisi' : 'Tersedia' }}
                                                </span>
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            @else
                <x-empty-state title="Pilih kos untuk melihat gedung 3D" message="Hasil pencarian akan muncul di sebelah kiri. Klik salah satu kos untuk menjelajahinya." />
            @endif
        </div>
    </div>
</div>
