<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SmartKos — Cari kos, tapi bikin hidup lebih rapi.</title>
    <meta name="description" content="Cari kos, lihat model 3D, lalu lanjut kelola sewa, pembayaran, dan kehidupan kosmu dalam satu tempat.">
    <meta property="og:title" content="SmartKos — Cari kos, tapi bikin hidup lebih rapi.">
    <meta property="og:description" content="Area publik buat eksplor kos dan area privat buat hidup di kos.">
    <meta property="og:image" content="{{ asset('images/icon-512.png') }}">
    @include('partials.pwa-head')
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/smartkos-ui.css') }}?v=brightwave1">
    <link rel="stylesheet" href="{{ asset('css/smartkos-desktop.css') }}?v=brightwave2">
    <link rel="stylesheet" href="{{ asset('css/smartkos-brightwave.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/smartkos-pop.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/smartkos-cloud.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/smartkos-cloud-pro.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/smartkos-cloud-polish.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/smartkos-club.css') }}?v=5">
</head>
<body class="app-body sk-cloud club-public">
<a class="club-skip" href="#utama">Lewati ke konten</a>
<header class="club-nav">
    <a class="club-brand" href="{{ route('home') }}"><img src="{{ asset('images/logo.png') }}" alt="" width="43" height="43">SmartKos<span aria-hidden="true">.</span></a>
    <nav aria-label="Navigasi utama"><a href="{{ route('rooms.index') }}">Cari kos</a><a href="{{ route('rooms.demo') }}">Tur 3D</a><a href="#fitur">Fitur</a></nav>
    <div class="club-nav-actions">@auth<a class="club-button" href="{{ route('dashboard') }}">Dashboard <x-ui-icon name="arrow-right" size="17"/></a>@else<a class="club-plain" href="{{ route('login') }}">Masuk</a><a class="club-button" href="{{ route('register') }}">Daftar <x-ui-icon name="arrow-right" size="17"/></a>@endauth</div>
</header>
<main id="utama" class="club-main">
    <section class="club-hero studio-hero">
        <div class="club-hero-text">
            <span class="studio-edition"><span class="studio-dot"></span> HIDUP MANDIRI, VERSI KAMU</span>
            <h1>Kos baru.<br><em>Life unlocked.</em></h1>
            <p>Temukan tempat yang cocok buatmu. Intip kamarnya lewat 3D, lalu jalani kehidupan kos dengan lebih teratur.</p>
            <form action="{{ route('rooms.index') }}" method="get" class="club-search">
                <div><label for="landing-kos">Lokasi atau nama kos</label><input id="landing-kos" name="q" type="search" maxlength="100" placeholder="Contoh: Bandung"></div>
                <div><label for="landing-price">Harga maksimal / bulan</label><select id="landing-price" name="harga"><option value="0">Semua harga</option>@foreach([500000,1000000,1500000,2000000,3000000] as $price)<option value="{{ $price }}">Rp {{ number_format($price,0,',','.') }}</option>@endforeach</select></div>
                <button class="club-button" type="submit"><x-ui-icon name="search" size="19"/> Cari kos <x-ui-icon name="arrow-right" size="17"/></button>
            </form>
            <span class="studio-search-note"><x-ui-icon name="check" size="16"/> Jelajahi katalog tanpa daftar akun.</span>
        </div>
        <div class="club-hero-visual studio-visual">
            <div class="studio-visual-top"><span>THE KOS EDIT / 01</span><span class="studio-model-tag"><x-ui-icon name="cube" size="16"/> 3D EXPLORER</span></div>
            <div class="studio-visual-stage"><span class="studio-orbit" aria-hidden="true"></span><span class="studio-orbit second" aria-hidden="true"></span><span class="studio-sticker" aria-hidden="true">make<br>it home<span>✦</span></span><span class="wave-visual-coordinate" aria-hidden="true">01 — HOME BASE</span><img class="club-hero-house" src="{{ asset('images/cloud-house.svg') }}" alt="Ilustrasi rumah SmartKos" width="216" height="190"><svg class="studio-star" viewBox="0 0 64 64" aria-hidden="true"><path d="M32 1Q35 28 63 32Q35 36 32 63Q28 36 1 32Q28 28 32 1Z" fill="#fff" stroke="#a4d5fa" stroke-width="1.5"/></svg></div>
            <a class="club-tour-ticket studio-ticket" href="{{ route('rooms.demo') }}"><img src="{{ asset('images/metro-building.png') }}" alt="" width="120" height="85"><span><small>MODEL CONTOH · INTERAKTIF</small><b>Jelajahi kos 3D</b></span><span class="studio-ticket-arrow"><x-ui-icon name="arrow-right" size="20"/></span></a>
        </div>
    </section>

    <section class="studio-mood-row" aria-label="Kenapa SmartKos enak dipakai">
        <article class="studio-mood-card mood-blue"><span><x-ui-icon name="search" size="22"/></span><div><b>Cari kos dulu</b><p>Landing page tetap fokus buat eksplor, filter, dan pilih vibe kos yang cocok.</p></div></article>
        <article class="studio-mood-card mood-aqua"><span><x-ui-icon name="cube" size="22"/></span><div><b>Lihat 3D tanpa bingung</b><p>Preview 3D tetap di area publik, jadi kamu bisa cek sebelum masuk ke dashboard.</p></div></article>
        <article class="studio-mood-card mood-sand"><span><x-ui-icon name="key" size="22"/></span><div><b>Masuk akun kalau sudah siap</b><p>Begitu cocok, lanjut ke pengajuan, sewa, pembayaran, dan rutinitas kosmu.</p></div></article>
    </section>

    <section class="studio-process" aria-label="Cara menggunakan SmartKos">
        @foreach([['01','search','Temukan kos','Cari berdasarkan lokasi dan budget.','rooms.index'],['02','cube','Lihat ruangnya','Coba tur gedung dan kamar.','rooms.demo'],['03','key','Mulai hidup mandiri','Kelola sewa dan rutinitasmu.',auth()->check()?'dashboard':'register']] as [$number,$icon,$label,$desc,$target])
            <a href="{{ route($target) }}" class="studio-step"><span class="studio-step-icon"><x-ui-icon :name="$icon" size="23"/></span><div><small>{{ $number }} / LANGKAH</small><b>{{ $label }}</b><p>{{ $desc }}</p></div><x-ui-icon name="chevron-right" size="17"/></a>
        @endforeach
    </section>
    <section class="club-section" aria-labelledby="club-catalog-title"><header class="club-section-head"><div><p>01 / TEMUKAN TEMPATMU</p><h2 id="club-catalog-title">Mau tinggal di mana?</h2></div><a class="club-plain" href="{{ route('rooms.index') }}">Semua kos <x-ui-icon name="arrow-right" size="17"/></a></header>
        @if($featured->isNotEmpty())<div class="club-listings">@foreach($featured as $kos)<article class="club-listing"><div class="club-listing-top"><span class="club-mini-icon"><x-ui-icon name="home" size="23"/></span><span>{{ $kos->available_rooms_count }} kamar tersedia</span></div><p>{{ $kos->area }} / {{ $kos->city }}</p><h3>{{ $kos->name }}</h3><strong>{{ $kos->rooms_min_price ? 'Rp '.number_format($kos->rooms_min_price,0,',','.') : 'Harga belum diisi' }} <small>/ bulan</small></strong>@if($kos->isSampleListing())<p>Data contoh — bukan properti terverifikasi.</p>@endif<a class="club-plain" href="{{ route('rooms.index',['q'=>$kos->name,'kos'=>$kos->id]) }}">Lihat kamar <x-ui-icon name="arrow-right" size="17"/></a></article>@endforeach</div>@else<div class="club-empty"><img src="{{ asset('images/cloud-house.svg') }}" alt="" width="112" height="100"><div><h3>Katalog belum terisi</h3><p>Kamu tetap bisa mencoba model gedung dan kamar 3D.</p></div><a class="club-button" href="{{ route('rooms.demo') }}">Coba demo 3D</a></div>@endif
        @if($stats['kos'] > 0)<p class="club-data-note">{{ $stats['kos'] }} kos · {{ $stats['rooms'] }} kamar tersedia · {{ $stats['areas'] }} area. Ketersediaan perlu dikonfirmasi ke pengelola.</p>@endif
    </section>
    <section class="club-section studio-feature-section" id="fitur"><header class="club-section-head"><div><p>02 / KEHIDUPAN KOS</p><h2>Hidup mandiri, lebih santai.</h2></div><p>Setelah punya akun, kelola rutinitasmu dari satu dashboard.</p></header><div class="club-feature-grid"><article class="club-feature club-feature-money"><span class="club-mini-icon"><x-ui-icon name="wallet" size="25"/></span><h3>Uang lebih terarah.</h3><p>Atur anggaran, catat pengeluaran, dan cek tagihan pribadi.</p><div class="club-wallet-art" aria-hidden="true"><span>CONTOH ANGGARAN</span><b>Rp 1.250.000</b><i></i></div></article><article class="club-feature club-feature-home"><span class="club-mini-icon"><x-ui-icon name="key" size="24"/></span><h3>Hunianmu, terurus.</h3><p>Pantau pengajuan sewa, invoice, dan verifikasi pembayaran.</p><img src="{{ asset('images/cloud-house.svg') }}" alt="" width="140" height="120" loading="lazy"></article><article class="club-feature club-feature-agenda"><span class="club-mini-icon"><x-ui-icon name="calendar" size="24"/></span><h3>Agenda tanpa chaos.</h3><p>Tugas, pengingat, dan jadwal dalam satu tempat.</p><img src="{{ asset('images/cloud-calendar.svg') }}" alt="" width="120" height="105" loading="lazy"></article><article class="club-feature club-feature-life"><span class="club-mini-icon"><x-ui-icon name="chat" size="24"/></span><h3>Butuh bantuan?</h3><p>Rencanakan menu, cek stok, buat daftar belanja, atau tanya KostBot.</p></article></div></section>
    <section class="wave-life-strip" aria-label="Fitur yang saling terhubung">
        <div class="wave-life-intro"><span>THE DAILY EDIT</span><h2>Dari dapur<br>ke dashboard.</h2><p>Rencanakan menu, belanja yang kurang, lalu simpan barang yang sudah dibeli ke stok.</p></div>
        <div class="wave-life-route">
            @foreach([['book','Menu mingguan','Susun menu'],['cart','Daftar belanja','Cek bahan yang kurang'],['cube','Stok bahan','Simpan hasil belanja']] as [$icon,$label,$detail])
                <div class="wave-life-item"><span><x-ui-icon :name="$icon" size="24"/></span><div><b>{{ $label }}</b><small>{{ $detail }}</small></div></div>
                @unless($loop->last)<span class="wave-life-next" aria-hidden="true"><x-ui-icon name="arrow-down" size="18"/></span>@endunless
            @endforeach
            <a class="club-button" href="{{ auth()->check() ? route('meals.index') : route('register') }}">{{ auth()->check() ? 'Buka menu mingguan' : 'Mulai atur rutinitas' }} <x-ui-icon name="arrow-right" size="18"/></a>
        </div>
    </section>
    <section class="club-final"><div><p>SMARTKOS / MULAI</p><h2>Ruangmu. Ritmemu.</h2><span>Satu akun untuk mengelola kehidupan kosmu, tanpa alur yang bikin bingung.</span></div><a class="club-button" href="{{ auth()->check() ? route('dashboard') : route('register') }}">{{ auth()->check() ? 'Buka dashboard' : 'Buat akun' }} <x-ui-icon name="arrow-right" size="19"/></a></section>
</main><footer class="club-footer"><a class="club-brand" href="{{ route('home') }}"><img src="{{ asset('images/logo.png') }}" alt="" width="36" height="36">SmartKos.</a><p>© {{ now()->year }} SmartKos</p><nav><a href="{{ route('rooms.index') }}">Cari kos</a><a href="{{ route('rooms.demo') }}">Tur 3D</a><a href="#fitur">Fitur</a></nav></footer></body></html>
