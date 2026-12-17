<div class="sk-room-layout space-y-5">
    {{-- Pencarian dan filter --}}
    <section class="sk-room-filter card card-pad" aria-label="Cari kos">
        <details class="sk-advanced-search mb-4"><summary><x-ui-icon name="search" size="17" /> Cari dengan kalimat <x-ui-icon name="chevron-down" size="16" class="sk-summary-chevron" /></summary><form wire:submit="applySmartQuery" class="sk-smart-search mt-2">
            <label for="smart-query" class="mb-1 block text-xs font-semibold text-indigo-800">Cari dengan kalimat</label>
            <div class="flex gap-2">
                <input id="smart-query" type="text" wire:model="smartQuery" maxlength="200"
                    placeholder="Contoh: kos putri dekat kampus ada AC maksimal 1,5 juta" class="input flex-1">
                <button type="submit" class="btn-primary shrink-0">Cari</button>
            </div>
            @if ($smartSummary !== '')
                <p class="mt-2 text-xs text-indigo-800" role="status">Filter pencarian: {{ $smartSummary }}</p>
            @endif
        </form></details>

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
            {{ $results->total() }} kos ditemukan
            @if ($area !== '')
                di daerah <span class="font-semibold text-slate-700">{{ $area }}</span>
            @endif
        </p>
    </section>

    <div class="sk-room-split grid gap-5 lg:grid-cols-3">
        {{-- Daftar hasil --}}
        <div class="sk-room-results space-y-3 lg:pr-1">
            <div class="sk-results-heading"><h2>Hasil pencarian</h2><span>{{ $results->total() }} kos</span></div>
            @if ($selected)<a href="#penampil-kos" class="sk-room-jump">Lihat kos terpilih <x-ui-icon name="arrow-down" size="16" /></a>@endif
            @forelse ($results as $row)
                @php $kos = $row['kos']; @endphp
                <button type="button" wire:key="kos-{{ $kos->id }}" wire:click="selectKos({{ $kos->id }})"
                    aria-pressed="{{ $selected && $selected['kos']->id === $kos->id ? 'true' : 'false' }}" class="sk-property-result card block w-full p-4 text-left transition hover:border-indigo-200 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 {{ $selected && $selected['kos']->id === $kos->id ? '!border-indigo-300 ring-2 ring-indigo-100' : '' }}">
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
                <x-empty-state title="Kos tidak ditemukan" message="Coba ubah kata kunci atau longgarkan filter yang aktif." /><a class="btn-secondary w-full" href="{{ route('rooms.demo') }}">Coba model kos 3D contoh <x-ui-icon name="arrow-right" size="16" /></a>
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
        <div id="penampil-kos" class="sk-room-detail space-y-4 lg:col-span-2">
            @if ($selected)
                @php
                    $kos = $selected['kos'];
                    $waNumber = $kos->isSampleListing() ? null : $kos->whatsappNumber();
                    $mapUrl = ! $kos->isSampleListing() && $kos->latitude !== null && $kos->longitude !== null
                        ? 'https://www.google.com/maps/search/?api=1&query=' . $kos->latitude . ',' . $kos->longitude
                        : null;
                @endphp

                <section class="card card-pad">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-lg font-bold text-slate-900">{{ $kos->name }}</h2>
                            @if($kos->isSampleListing())<p class="sk-demo-note">Data contoh · harga dan lokasi belum diverifikasi</p>@endif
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
                    <div wire:key="stage-{{ $stageKey }}" wire:ignore class="sk-tour"
                        x-data="{
                            mode: 'loading', renderer: '', roomId: null, hoverId: null, selectedRoom: null, tab: '3d', timer: null,
                            rooms: {{ Js::from($viewerRooms) }}, labels: {{ Js::from($facilityLabels) }},
                            wa: {{ Js::from($waNumber) }}, kosName: {{ Js::from($kos->name) }},
                            get room() { return this.rooms.find(item => item.id === this.selectedRoom) ?? null; },
                            money(value) { return new Intl.NumberFormat('id-ID', {style:'currency',currency:'IDR',maximumFractionDigits:0}).format(value ?? 0); },
                            waLink(item) { return this.wa && item ? 'https://wa.me/' + this.wa + '?text=' + encodeURIComponent('Halo, saya tertarik dengan ' + item.name + ' di ' + this.kosName + '.') : null; },
                            init() { this.selectedRoom = (this.rooms.find(r => r.match && r.status === 'tersedia') ?? this.rooms.find(r => r.match) ?? this.rooms[0])?.id; this.watchViewer(); },
                            destroy() { clearInterval(this.timer); },
                            watchViewer() { clearInterval(this.timer); let tries = 0; this.timer = setInterval(() => { const v = this.$refs.viewer; if(v?.dataset.mode && v.dataset.mode !== 'loading') { this.mode = v.dataset.mode; this.renderer = v.dataset.renderer || ''; clearInterval(this.timer); if(this.mode === 'error') this.tab = 'plan'; } else if(++tries > 100) { this.mode = 'error'; this.tab = 'plan'; clearInterval(this.timer); } }, 250); },
                            retry() { if(!this.$refs.viewer?.retry) { location.reload(); return; } this.mode = 'loading'; this.tab = '3d'; this.$refs.viewer.retry(); this.watchViewer(); },
                            choose(id) { this.selectedRoom = id; if(this.tab === '3d' && !['loading','error'].includes(this.mode)) this.showRoom('dollhouse'); },
                            showRoom(view) { if(!this.room || ['loading','error'].includes(this.mode)) return; this.tab = '3d'; this.$nextTick(() => this.$dispatch('kos-goto', { id: this.selectedRoom, view })); },
                            showBuilding() { this.tab = '3d'; this.$nextTick(() => this.$dispatch('kos-reset')); }
                        }"
                        @kos-state.window="mode = $event.detail.mode; renderer = $event.detail.renderer || $refs.viewer?.dataset.renderer || ''; roomId = $event.detail.roomId ?? null; hoverId = $event.detail.hoverId ?? null; if(roomId) selectedRoom = roomId; if(mode === 'error') tab = 'plan'">
                        <div class="sk-tour-heading">
                            <div><h3>Studio tur kos</h3><p>Model 3D ilustratif, bukan foto atau denah terukur.</p><p x-show="renderer === 'software'" x-cloak>Mode 3D ringan aktif. Tampak gedung dan kamar dapat diputar.</p></div>
                            <div class="sk-tour-tabs" role="group" aria-label="Mode penampil">
                                <button type="button" :aria-pressed="tab === '3d'" @click="tab = '3d'" :disabled="mode === 'error'">3D</button>
                                <button type="button" :aria-pressed="tab === 'plan'" @click="tab = 'plan'">Denah lantai</button>
                            </div>
                        </div>
                        <div class="sk-tour-screen">
                            <div x-show="tab === '3d'" class="sk-viewer-stage">
                                <kos-viewer x-ref="viewer" data-rooms="{{ json_encode($viewerRooms) }}"></kos-viewer>
                                <div x-show="mode === 'loading'" class="sk-tour-loading"><span class="sk-loader"></span>Memuat model 3D…</div>
                                <div x-show="mode === 'error'" x-cloak class="sk-tour-loading">3D belum tersedia. Gunakan denah lantai.</div>
                                <div x-show="mode !== 'loading' && mode !== 'error'" x-cloak class="sk-tour-caption" role="status"><span class="sk-live-dot"></span><span x-text="mode === 'inside' ? 'Di dalam kamar' : mode === 'dollhouse' ? 'Tampak kamar' : mode === 'entering' ? 'Masuk kamar…' : mode === 'leaving' ? 'Kembali ke gedung…' : 'Tampak gedung'"></span></div>
                                <div x-show="mode === 'overview' || mode === 'dollhouse'" x-cloak class="sk-tour-zoom">
                                    <button type="button" aria-label="Perbesar" @click="$dispatch('kos-zoom', { factor: .8 })">+</button>
                                    <button type="button" aria-label="Perkecil" @click="$dispatch('kos-zoom', { factor: 1.25 })">−</button>
                                </div>
                                <div x-show="mode === 'inside'" x-cloak class="sk-tour-move" aria-label="Kontrol berjalan">
                                    @foreach ([['forward','Maju'],['left','Geser kiri'],['back','Mundur'],['right','Geser kanan']] as [$dir,$label])
                                    <button type="button" aria-label="{{ $label }}" @pointerdown.prevent="$dispatch('kos-move',{dir:'{{ $dir }}',on:true})" @pointerup="$dispatch('kos-move',{dir:'{{ $dir }}',on:false})" @pointerleave="$dispatch('kos-move',{dir:'{{ $dir }}',on:false})" @pointercancel="$dispatch('kos-move',{dir:'{{ $dir }}',on:false})"><x-ui-icon :name="['forward'=>'arrow-up','back'=>'arrow-down','left'=>'arrow-left','right'=>'arrow-right'][$dir]" size="21" /></button>
                                    @endforeach
                                </div>
                            </div>
                            <div x-show="tab === 'plan'" x-cloak class="sk-floor-plan">
                                <div class="sk-plan-heading"><div><h4>Pilih kamar dari denah</h4><p>Nomor lantai dan posisi mengikuti data kamar.</p></div><button type="button" x-show="mode === 'error'" @click="retry()" class="btn-secondary btn-sm">Coba 3D lagi</button></div>
                                @foreach(collect($viewerRooms)->groupBy('floor')->sortKeysDesc() as $floor => $floorRooms)
                                <div class="sk-floor-row"><span>Lantai {{ $floor }}</span><div>
                                    @foreach($floorRooms->sortBy('slot') as $item)
                                    <button type="button" class="sk-floor-room {{ $item['status'] === 'tersedia' ? 'is-free' : 'is-taken' }}" :aria-pressed="selectedRoom === '{{ $item['id'] }}'" @click="choose('{{ $item['id'] }}')">
                                        <strong>{{ $item['name'] }}</strong><small>{{ $item['status'] === 'tersedia' ? 'Tersedia' : 'Terisi' }}</small>
                                    </button>
                                    @endforeach
                                </div></div>
                                @endforeach
                            </div>
                            <div class="sk-tour-toolbar" x-show="tab === '3d'" x-cloak>
                                <button type="button" :aria-pressed="mode === 'overview'" @click="showBuilding()" :disabled="mode === 'loading' || mode === 'error'">Gedung</button>
                                <button type="button" :aria-pressed="mode === 'dollhouse'" @click="showRoom('dollhouse')" :disabled="!room || mode === 'loading' || mode === 'error'">Lihat interior</button>
                                <button x-show="renderer !== 'software'" type="button" :aria-pressed="mode === 'inside'" @click="showRoom('inside')" :disabled="!room || mode === 'loading' || mode === 'error'">Masuk virtual</button>
                            </div>
                            <p class="sk-tour-help" x-show="tab === '3d'" x-text="mode === 'inside' ? 'Geser untuk menoleh. Pakai tombol arah atau WASD untuk berjalan.' : 'Pilih kamar untuk melihat interior. Geser untuk memutar, gunakan + / − untuk zoom.'"></p>
                        </div>
                        <div class="sk-room-inspector">
                            <div class="sk-room-picker">
                                <div class="sk-picker-heading"><h3>Daftar kamar</h3><span>{{ collect($viewerRooms)->where('status','tersedia')->count() }} tersedia</span></div>
                                @foreach(collect($viewerRooms)->groupBy('floor')->sortKeys() as $floor => $floorRooms)
                                <p class="sk-floor-label">Lantai {{ $floor }}</p>
                                @foreach($floorRooms as $item)
                                <button type="button" class="sk-room-option" :aria-pressed="selectedRoom === '{{ $item['id'] }}'" @click="choose('{{ $item['id'] }}')">
                                    <span><strong>{{ $item['name'] }}</strong><small>{{ $item['size'] }} @unless($item['match']) · di luar filter @endunless</small></span>
                                    <span><strong>Rp {{ number_format($item['price'],0,',','.') }}</strong><small class="{{ $item['status'] === 'tersedia' ? 'sk-free-text' : '' }}">{{ $item['status'] === 'tersedia' ? 'Tersedia' : 'Terisi' }}</small></span>
                                </button>
                                @endforeach
                                @endforeach
                            </div>
                            <div class="sk-selected-room" x-show="room" x-cloak>
                                <p class="sk-floor-label">Kamar terpilih</p><h3 x-text="room?.name"></h3>
                                <p class="sk-room-cost"><span x-text="money(room?.price)"></span><small> / bulan</small></p>
                                <p>Lantai <span x-text="room?.floor"></span> · <span x-text="room?.size"></span> · <span x-text="room?.status === 'tersedia' ? 'Tersedia' : 'Terisi'"></span></p>
                                <p class="sk-room-description" x-text="room?.description || 'Belum ada deskripsi kamar.'"></p>
                                <h4>Fasilitas tercatat</h4><ul class="sk-facility-list"><template x-for="key in room?.facilities ?? []" :key="key"><li x-text="labels[key] ?? key"></li></template></ul>
                                <p x-show="!room?.facilities?.length">Belum ada informasi fasilitas.</p>
                                <button type="button" class="btn-primary" @click="showRoom('dollhouse')" :disabled="mode === 'loading' || mode === 'error'">Lihat interior 3D</button>
                                <a class="btn-secondary" x-show="room?.status === 'tersedia' && waLink(room)" :href="waLink(room)" target="_blank" rel="noopener noreferrer">Tanya pengelola</a>
                                @unless($kos->isSampleListing())
                                    <a x-show="room?.status === 'tersedia' && room?.price > 0" :href="room ? @js(url('/sewa/ajukan')) + '/' + room.id.slice(1) : '#'" class="btn-primary">Ajukan sewa <x-ui-icon name="arrow-right" /></a>
                                @else
                                    <p class="sk-demo-note">Listing contoh tidak dapat diajukan untuk sewa.</p>
                                @endunless
                                @auth <a class="btn-ghost" href="{{ route('chat.index') }}">Tanya KostBot</a> @endauth
                            </div>
                        </div>
                        <noscript><p>Aktifkan JavaScript untuk menjelajah 3D. Rincian kamar:</p><ul>@foreach($viewerRooms as $item)<li>{{ $item['name'] }} · Rp {{ number_format($item['price'],0,',','.') }} · {{ $item['status'] }} · {{ collect($item['facilities'])->map(fn($f) => $facilityLabels[$f] ?? $f)->implode(', ') }}</li>@endforeach</ul></noscript>
                    </div>
                @endif
            @else
                <div class="sk-empty-demo"><img src="{{ asset('images/metro-building.png') }}" alt="Model gedung kos contoh"><h3>Belum ada kos yang dipilih</h3><p>Coba gedung contoh tanpa perlu memasukkan data ke database.</p><a class="btn-primary" href="{{ route('rooms.demo') }}">Jelajahi contoh 3D <x-ui-icon name="arrow-right" size="16" /></a></div>
            @endif
        </div>
    </div>
</div>
