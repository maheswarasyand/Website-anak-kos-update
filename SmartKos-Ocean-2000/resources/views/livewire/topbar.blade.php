<header class="sk-topbar sticky top-0 z-20 border-b border-slate-200/70 bg-white/70 backdrop-blur-xl before:absolute before:inset-x-0 before:top-0 before:h-[3px] before:bg-gradient-to-r before:from-violet-500 before:via-indigo-600 before:to-emerald-500 before:content-['']">
    <div class="mx-auto flex h-20 max-w-[1500px] items-center gap-3 px-4 sm:px-6 lg:px-8">
        <button type="button" @click="sidebarOpen = true"
            class="grid h-10 w-10 place-items-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:border-slate-300 hover:text-slate-800 lg:hidden"
            aria-label="Buka menu" aria-controls="sk-sidebar" :aria-expanded="sidebarOpen">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <div class="min-w-0 flex-1">
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Ruang kos kamu</p>
            <h1 class="truncate text-lg font-bold text-slate-800 sm:text-xl">{{ $pageTitle === 'Dashboard' ? 'Beranda' : $pageTitle }}</h1>
        </div>

        <div class="sk-search relative block" wire:click.outside="closeSearch"
            @keydown.window="if ($event.key === '/' && !$event.ctrlKey && !$event.metaKey && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName) && !document.activeElement.isContentEditable) { $event.preventDefault(); $wire.openSearch(); }">
            @if ($searchOpen)
                <div class="sk-search-field flex w-56 max-w-[calc(100vw-8rem)] items-center gap-2 rounded-xl border border-indigo-200 bg-white px-3 py-2 shadow-sm ring-2 ring-indigo-100 sm:w-64 lg:w-72">
                    <svg class="h-4 w-4 shrink-0 text-slate-500" fill="none" stroke="currentColor" stroke-width="2"
                        viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="6"></circle>
                        <path d="M16 16l5 5"></path>
                    </svg>
                    <input type="search" wire:model.live.debounce.300ms="search" maxlength="100"
                        placeholder="Cari menu, resep, kos, tugas..." aria-label="Cari data"
                        wire:keydown.enter="openFirst" x-init="$nextTick(() => $el.focus())"
                        class="w-full border-0 bg-transparent text-sm text-slate-800 outline-none placeholder:text-slate-400 focus:ring-0">
                    <button type="button" wire:click="closeSearch"
                        class="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                        aria-label="Tutup pencarian">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M18 6 6 18" />
                        </svg>
                    </button>
                </div>

                <div class="sk-search-results absolute right-0 top-full z-30 mt-2 max-h-[min(70vh,28rem)] w-80 overflow-y-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-xl lg:w-96">
                    @if (mb_strlen(trim($search)) < 2)
                        <p class="px-3 py-4 text-sm text-slate-500">Ketik minimal 2 karakter, misalnya <span class="font-semibold text-slate-700">resep</span>, <span class="font-semibold text-slate-700">kos</span>, atau nama tugasmu. Tekan Enter untuk membuka hasil pertama.</p>
                    @elseif ($searchResults->isNotEmpty())
                        <p class="px-3 py-2 text-xs font-semibold uppercase tracking-wide text-slate-400">Hasil pencarian</p>
                        @foreach ($searchResults as $index => $result)
                            <a wire:key="topbar-search-{{ $result['type'] }}-{{ $index }}"
                                href="{{ $result['url'] }}" wire:navigate wire:click="closeSearch"
                                class="block rounded-xl px-3 py-2.5 transition hover:bg-indigo-50">
                                <span class="flex items-center justify-between gap-3">
                                    <span class="truncate text-sm font-semibold text-slate-800">{{ $result['title'] }}</span>
                                    <span class="badge-neutral shrink-0">{{ $result['type'] }}</span>
                                </span>
                                <span class="mt-1 block truncate text-xs text-slate-500">{{ $result['detail'] }}</span>
                            </a>
                        @endforeach
                    @else
                        <p class="px-3 py-4 text-sm text-slate-500">Tidak ada hasil untuk “{{ trim($search) }}”.</p>
                    @endif
                </div>
            @else
                <button type="button" wire:click="openSearch"
                    class="flex h-10 items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-600 shadow-sm transition hover:border-indigo-200 hover:bg-white hover:text-indigo-700"
                    aria-label="Buka pencarian">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="6"></circle>
                        <path d="M16 16l5 5"></path>
                    </svg>
                    <span class="hidden sm:inline">Cari</span>
                    <kbd class="ml-3 hidden rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] text-slate-400 lg:inline">
                        /
                    </kbd>
                </button>
            @endif
        </div>

        <div class="relative flex items-center gap-2 sm:gap-3" wire:click.outside="closeNotifications">
            <div class="relative">
                <button type="button" wire:click="toggleNotifications"
                    class="relative grid h-10 w-10 place-items-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:border-indigo-200 hover:text-indigo-700"
                    aria-label="Notifikasi" aria-expanded="{{ $notificationsOpen ? 'true' : 'false' }}">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    @if ($notifications->isNotEmpty())
                        <span class="absolute -right-1 -top-1 grid h-4 min-w-4 place-items-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white">
                            {{ $notifications->count() }}
                        </span>
                    @endif
                </button>

                @if ($notificationsOpen)
                    <section class="sk-notification-results absolute right-0 top-full z-30 mt-2 w-[min(22rem,calc(100vw-2rem))] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl"
                        aria-label="Notifikasi dan agenda">
                        <div class="border-b border-slate-100 px-4 py-3">
                            <h2 class="font-semibold text-slate-900">Agenda mendatang</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Pengingat, tugas, dan jadwal untuk 7 hari ke depan.</p>
                        </div>
                        <div class="max-h-96 overflow-y-auto p-2">
                            @forelse ($notifications as $index => $notification)
                                <a wire:key="topbar-notification-{{ $index }}"
                                    href="{{ $notification['url'] }}" wire:navigate
                                    class="block rounded-xl px-3 py-2.5 transition hover:bg-indigo-50">
                                    <span class="flex items-start justify-between gap-3">
                                        <span class="text-sm font-semibold text-slate-800">{{ $notification['title'] }}</span>
                                        <span class="badge-info shrink-0">{{ $notification['type'] }}</span>
                                    </span>
                                    <span class="mt-1 block text-xs text-slate-500">{{ $notification['detail'] }}</span>
                                </a>
                            @empty
                                <div class="px-4 py-8 text-center">
                                    <p class="font-medium text-slate-700">Tidak ada agenda mendatang</p>
                                    <p class="mt-1 text-sm text-slate-500">Pengingat, tugas, dan jadwal terdekat akan muncul di sini.</p>
                                </div>
                            @endforelse
                        </div>
                    </section>
                @endif
            </div>

            @auth
            <a href="{{ route('profile.edit') }}" wire:navigate
                class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-2 py-1.5 shadow-sm transition hover:border-indigo-200 hover:bg-indigo-50/50"
                aria-label="Buka profil {{ auth()->user()->name }}">
                <div class="grid h-8 w-8 shrink-0 place-items-center overflow-hidden rounded-full bg-gradient-to-br from-slate-800 to-slate-600 text-xs font-semibold text-white">
                    @if (auth()->user()->avatar_path)
                        <img src="{{ url('storage/'.auth()->user()->avatar_path) }}"
                            alt="" class="h-full w-full object-cover">
                    @else
                        {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                    @endif
                </div>
                <div class="hidden min-w-0 sm:block">
                    <p class="max-w-28 truncate text-sm font-semibold text-slate-800">{{ auth()->user()->name ?? 'Guest' }}</p>
                    <p class="text-[10px] text-slate-400">Profil akun</p>
                </div>
            </a>
            @else
                <a href="{{ route('login') }}" class="btn-primary btn-sm">Masuk</a>
            @endauth
        </div>
    </div>
</header>
