<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SmartKos · Teman anak kos untuk anggaran, tagihan, resep, dan cari kos 3D</title>
    <meta name="description"
        content="SmartKos membantu anak kos mengatur anggaran, tagihan sewa, tugas, resep, dan mencari kos per daerah dengan tampilan 3D. Teman hidup anak kos · Gratis.">
    <meta property="og:type" content="website">
    <meta property="og:title" content="SmartKos · Teman anak kos">
    <meta property="og:description"
        content="Anggaran, tagihan, tugas, resep, laporan, dan cari kos 3D dalam satu aplikasi.">
    <meta property="og:image" content="{{ asset('images/icon-512.png') }}">
    @include('partials.pwa-head')
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/smartkos-ui.css') }}">
</head>

<body class="app-body sk-landing min-h-full text-slate-800 antialiased">
    <a href="#utama"
        class="sr-only z-[60] rounded-xl bg-white px-4 py-2 text-sm font-semibold text-indigo-700 shadow-lg focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Lewati
        ke konten</a>

    {{-- Navigasi --}}
    <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/80 backdrop-blur-xl">
        <nav class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6"
            aria-label="Navigasi utama">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <img src="{{ asset('images/logo.png') }}" alt="" width="36" height="36"
                    class="h-9 w-9 rounded-xl object-contain">
                <span class="brand-text text-lg font-bold">SmartKos</span>
            </a>
            <div class="hidden items-center gap-6 text-sm font-medium text-slate-600 md:flex">
                <a href="#fitur" class="hover:text-indigo-700">Fitur</a>
                <a href="#cari-kos" class="hover:text-indigo-700">Cari kos</a>
                <a href="#tanya-jawab" class="hover:text-indigo-700">Tanya jawab</a>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('login') }}" class="btn-ghost">Masuk</a>
                <a href="{{ route('register') }}" class="btn-primary">Daftar gratis</a>
            </div>
        </nav>
    </header>

    <main id="utama">
        {{-- Hero --}}
        <section class="sk-landing-hero relative isolate overflow-hidden">
            <span class="hero-orb -right-20 -top-24 h-96 w-96 bg-cyan-300/40" aria-hidden="true"></span>
            <span class="hero-orb -left-24 top-48 h-80 w-80 bg-emerald-300/30" style="animation-delay: -8s"
                aria-hidden="true"></span>

            <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 pb-20 pt-14 sm:px-6 lg:grid-cols-2 lg:pt-20">
                <div>
                    <p
                        class="inline-flex items-center gap-2 rounded-full border border-indigo-100 bg-white/80 px-3.5 py-1.5 text-xs font-semibold text-indigo-700 shadow-sm">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        Teman hidup anak kos · Gratis
                    </p>
                    <h1 class="mt-5 text-4xl font-extrabold leading-[1.1] tracking-tight text-slate-900 sm:text-5xl">
                        Hidup ngekos.<br><span class="brand-text">Lebih teratur.</span>
                    </h1>
                    <p class="mt-5 max-w-xl text-lg leading-8 text-slate-600">
                        Atur anggaran, tagihan sewa, tugas, dan resep hemat. Cari kos per daerah, jelajahi gedungnya
                        dalam 3D, dan biarkan KostBot membantu mencatat lewat chat.
                    </p>
                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <a href="{{ route('register') }}" class="btn-primary !min-h-12 !px-6 !text-base">Mulai
                            sekarang</a>
                        <a href="{{ route('recipes.index') }}" class="btn-secondary !min-h-12 !px-6 !text-base">Lihat
                            resep</a>
                    </div>
                </div>

                {{-- Cuplikan tampilan aplikasi --}}
                <div class="sk-landing-preview relative mx-auto w-full max-w-md" aria-hidden="true">
                    <p class="sk-preview-label">Pratinjau aplikasi · data contoh</p>
                    <div
                        class="rounded-3xl border border-slate-200 bg-white p-5 shadow-[0_30px_80px_rgba(21,83,184,0.18)]">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-semibold text-slate-800">Sisa anggaran</p>
                            <span
                                class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Terkendali</span>
                        </div>
                        <p class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900">Rp 1.250.000</p>
                        <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="brand-gradient h-full w-[58%] rounded-full"></div>
                        </div>
                        <p class="mt-2 text-xs text-slate-500">Terpakai 58% · batas aman Rp 62.000 per hari</p>
                    </div>
                    <div
                        class="ml-8 mt-4 flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-lg">
                        <span
                            class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-rose-400 to-rose-600 text-white">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                            </svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-800">Sewa kos</p>
                            <p class="text-xs text-slate-500">Rp 1.200.000</p>
                        </div>
                        <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">2 hari
                            lagi</span>
                    </div>
                    <div
                        class="-ml-2 mt-4 max-w-[19rem] space-y-2 rounded-2xl border border-slate-200 bg-white p-4 shadow-lg">
                        <p class="ml-auto w-fit rounded-2xl rounded-br-md bg-indigo-600 px-3.5 py-2 text-sm text-white">
                            catat pengeluaran makan siang 25rb</p>
                        <p class="w-fit rounded-2xl rounded-bl-md bg-slate-100 px-3.5 py-2 text-sm text-slate-700">Sudah
                            dicatat. Sisa anggaran bulan ini Rp 1.225.000.</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Angka --}}
        @if ($stats['kos'] > 0)
            <section class="border-y border-slate-200/70 bg-white/70" aria-label="Ringkasan kos">
                <dl class="mx-auto grid max-w-6xl grid-cols-3 gap-4 px-4 py-6 text-center sm:px-6">
                    <div>
                        <dt class="text-xs text-slate-500">Kos terdaftar</dt>
                        <dd class="mt-1 text-2xl font-extrabold text-slate-900 sm:text-3xl">{{ $stats['kos'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Kamar tersedia</dt>
                        <dd class="mt-1 text-2xl font-extrabold text-emerald-700 sm:text-3xl">{{ $stats['rooms'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Daerah</dt>
                        <dd class="mt-1 text-2xl font-extrabold text-slate-900 sm:text-3xl">{{ $stats['areas'] }}</dd>
                    </div>
                </dl>
            </section>
        @endif

        {{-- Fitur --}}
        <section id="fitur" class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
            <div class="mx-auto max-w-2xl text-center">
                <h2 class="text-3xl font-extrabold tracking-tight text-slate-900">Satu aplikasi untuk keseharian anak
                    kos</h2>
                <p class="mt-3 text-slate-600">Dari uang bulanan sampai makan malam, semuanya saling terhubung.</p>
            </div>
            <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
        ['Anggaran dan pengeluaran', 'Catat tiap pengeluaran, pantau sisa anggaran, dan lihat grafiknya.', 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z', 'from-emerald-500 to-teal-600'],
        ['Tagihan dan pengingat', 'Sewa, listrik, dan internet tercatat. Pengingat dikirim sebelum jatuh tempo.', 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z', 'from-rose-400 to-rose-600'],
        ['Laporan PDF dan Excel', 'Ringkasan bulanan per kategori yang siap diunduh dan dibagikan.', 'M9 17v-6m3 6V7m3 10v-4M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z', 'from-indigo-500 to-indigo-700'],
        ['Tugas dan jadwal', 'Papan tugas, kalender, dan pengingat supaya tenggat tidak terlewat.', 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z', 'from-amber-400 to-orange-500'],
        ['Resep dari stokmu', 'Rekomendasi masakan sesuai bahan yang ada, lengkap dengan daftar belanja.', 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253', 'from-lime-500 to-emerald-600'],
        ['Cari kos 3D', 'Cari per daerah, bandingkan harga, lalu masuk ke kamar dari sudut pandangmu.', 'M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9', 'from-cyan-400 to-indigo-600'],
        ['KostBot, asisten AI', 'Catat pengeluaran, tugas, dan tagihan lewat chat. Tanya apa saja soal datamu.', 'M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z', 'from-violet-400 to-indigo-600'],
    ] as [$title, $text, $icon, $gradient])
                    <article class="card p-5 transition hover:-translate-y-0.5 hover:shadow-md">
                        <span
                            class="grid h-11 w-11 place-items-center rounded-xl bg-gradient-to-br {{ $gradient }} text-white shadow-sm">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8"
                                viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" />
                            </svg>
                        </span>
                        <h3 class="mt-4 text-base font-bold text-slate-900">{{ $title }}</h3>
                        <p class="mt-1.5 text-sm leading-6 text-slate-600">{{ $text }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        {{-- Cari kos --}}
        <section id="cari-kos" class="auth-art">
            <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
                <div class="mx-auto max-w-2xl text-center">
                    <h2 class="text-3xl font-extrabold tracking-tight">Cari kos per daerah, lihat dulu dalam 3D</h2>
                    <p class="mt-3 text-indigo-100/90">Filter harga dan fasilitas, atau cukup ketik "kos putri dekat
                        kampus ada AC maksimal 1,5 juta".</p>
                </div>

                @if ($featured->isNotEmpty())
                    <div class="mt-10 grid gap-5 md:grid-cols-3">
                        @foreach ($featured as $kos)
                            @php
                                $available = $kos->rooms->where('status', 'tersedia')->count();
                                $minPrice = $kos->rooms->min('price');
                            @endphp
                            <article class="rounded-2xl border border-white/15 bg-white/10 p-5 backdrop-blur">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <h3 class="truncate text-base font-bold">{{ $kos->name }}</h3>
                                        <p class="mt-0.5 text-sm text-indigo-100/80">{{ $kos->area }},
                                            {{ $kos->city }}</p>
                                    </div>
                                    <span
                                        class="shrink-0 rounded-full bg-white/15 px-2.5 py-1 text-xs font-semibold">{{ $kos->gender_label }}</span>
                                </div>
                                <p class="mt-4 text-sm text-indigo-100/80">Mulai dari</p>
                                <p class="text-2xl font-extrabold">
                                    {{ $minPrice ? 'Rp ' . number_format($minPrice, 0, ',', '.') : '-' }}<span
                                        class="text-sm font-medium text-indigo-100/80"> / bulan</span></p>
                                <p
                                    class="mt-3 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $available > 0 ? 'bg-emerald-400/20 text-emerald-100' : 'bg-rose-400/20 text-rose-100' }}">
                                    {{ $available }} dari {{ $kos->rooms->count() }} kamar tersedia
                                </p>
                            </article>
                        @endforeach
                    </div>
                @endif

                <div class="mt-10 text-center">
                    <a href="{{ route('register') }}"
                        class="btn-primary !min-h-12 !bg-white !px-6 !text-base !text-indigo-700 hover:!bg-indigo-50">Daftar
                        untuk menjelajah 3D</a>
                </div>
            </div>
        </section>

        {{-- Cara kerja --}}
        <section class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
            <h2 class="text-center text-3xl font-extrabold tracking-tight text-slate-900">Mulai dalam tiga langkah</h2>
            <ol class="mt-12 grid gap-6 md:grid-cols-3">
                @foreach ([['Daftar gratis', 'Buat akun dengan email. Tidak perlu kartu kredit.'], ['Isi anggaran bulananmu', 'Tentukan total anggaran, lalu mulai mencatat pengeluaran dan tagihan.'], ['Biarkan SmartKos bekerja', 'Dapatkan pengingat, laporan, rekomendasi resep, dan saran dari KostBot.']] as $i => [$title, $text])
                    <li class="card p-6">
                        <span
                            class="brand-gradient grid h-10 w-10 place-items-center rounded-full text-base font-extrabold text-white">{{ $i + 1 }}</span>
                        <h3 class="mt-4 text-lg font-bold text-slate-900">{{ $title }}</h3>
                        <p class="mt-1.5 text-sm leading-6 text-slate-600">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Tanya jawab --}}
        <section id="tanya-jawab" class="mx-auto max-w-3xl px-4 pb-20 sm:px-6">
            <h2 class="text-center text-3xl font-extrabold tracking-tight text-slate-900">Pertanyaan yang sering muncul
            </h2>
            <div class="mt-10 space-y-3">
                @foreach ([['Apakah SmartKos gratis?', 'Ya. Semua fitur utama bisa dipakai tanpa biaya. KostBot tetap menjawab dari datamu; jawaban AI lanjutan aktif jika pengelola memasang kunci API.'], ['Apakah datanya aman?', 'Datamu hanya bisa dilihat oleh akunmu. Halaman pribadi tidak disimpan di cache perangkat saat memakai mode aplikasi.'], ['Apakah pengingat tagihan dikirim otomatis?', 'Ya. Tagihan yang segera jatuh tempo atau terlambat muncul di lonceng notifikasi dan dikirim lewat email setiap pagi.']] as [$question, $answer])
                    <details class="group card p-5 open:shadow-md">
                        <summary
                            class="flex cursor-pointer list-none items-center justify-between gap-4 text-base font-semibold text-slate-900">
                            {{ $question }}
                            <svg class="h-5 w-5 shrink-0 text-slate-400 transition group-open:rotate-180"
                                fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </summary>
                        <p class="mt-3 text-sm leading-6 text-slate-600">{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    </main>

    <footer class="border-t border-slate-200 bg-white/80">
        <div
            class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-8 text-sm text-slate-500 sm:px-6">
            <p class="flex items-center gap-2.5">
                <img src="{{ asset('images/logo.png') }}" alt="" width="28" height="28"
                    class="h-7 w-7 rounded-lg object-contain">
                © {{ now()->year }} SmartKos · Teman anak kos
            </p>
            <nav class="flex gap-5" aria-label="Tautan kaki">
                <a href="{{ route('login') }}" class="hover:text-indigo-700">Masuk</a>
                <a href="{{ route('register') }}" class="hover:text-indigo-700">Daftar</a>
            </nav>
        </div>
    </footer>
</body>

</html>
