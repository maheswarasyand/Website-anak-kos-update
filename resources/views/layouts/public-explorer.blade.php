<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · SmartKos</title>
    @include('partials.pwa-head')
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/smartkos-ui.css') }}?v=desktop1">
    <link rel="stylesheet" href="{{ asset('css/smartkos-desktop.css') }}?v=brightwave2">
    @livewireStyles
    <link rel="stylesheet" href="{{ asset('css/smartkos-brightwave.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/smartkos-pop.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/smartkos-cloud.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/smartkos-cloud-pro.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/smartkos-cloud-polish.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/smartkos-club.css') }}?v=5">
</head>
<body class="app-body sk-pop sk-cloud sk-public-explorer antialiased">
    <header class="sk-public-header">
        <nav aria-label="Navigasi utama">
            <a class="sk-public-brand" href="{{ route('home') }}"><img src="{{ asset('images/logo.png') }}" alt="" width="38" height="38">SmartKos</a>
            <a href="{{ route('rooms.index') }}" @if(request()->routeIs('rooms.index')) aria-current="page" @endif class="sk-public-current">Cari kos</a><a href="{{ route('rooms.demo') }}" @if(request()->routeIs('rooms.demo')) aria-current="page" @endif class="sk-public-demo-link">Demo 3D</a>
            <div class="sk-public-account">@auth<a href="{{ route('dashboard') }}" class="btn-primary">Dashboard</a>@else<a href="{{ route('login') }}" class="btn-ghost">Masuk</a><a href="{{ route('register') }}" class="btn-primary">Daftar</a>@endauth</div>
        </nav>
    </header>
    <main class="sk-public-main" id="konten-utama">
        <a class="sk-back-home" href="{{ route('home') }}"><x-ui-icon name="arrow-left" size="16" /> Kembali ke beranda</a>
        @yield('content')
    </main>
    <footer class="sk-public-footer">SmartKos · Model 3D merupakan visualisasi ilustratif. Konfirmasi kondisi kamar kepada pengelola.</footer>
    @livewireScripts
</body>
</html>
