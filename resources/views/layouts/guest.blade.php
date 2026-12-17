<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Akun') · {{ config('app.name', 'SmartKos') }}</title>
    @include('partials.pwa-head')
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/smartkos-ui.css') }}?v=desktop1">
    <link rel="stylesheet" href="{{ asset('css/smartkos-desktop.css') }}?v=brightwave2">
    <link rel="stylesheet" href="{{ asset('css/smartkos-brightwave.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/smartkos-pop.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/smartkos-cloud.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/smartkos-cloud-pro.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/smartkos-cloud-polish.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/smartkos-club.css') }}?v=5">
</head>

<body class="app-body sk-pop sk-cloud sk-auth min-h-full text-[#171717] antialiased">
    <main class="sk-auth-layout grid min-h-screen lg:grid-cols-[1.05fr_1fr]">
        <aside class="auth-art hidden flex-col justify-between p-10 lg:flex xl:p-14">
            <span class="hero-orb -right-16 top-10 h-72 w-72 bg-cyan-400/40" aria-hidden="true"></span>
            <span class="hero-orb -bottom-24 left-10 h-72 w-72 bg-blue-400/25" style="animation-delay: -7s"
                aria-hidden="true"></span>

            <a href="{{ route('home') }}" class="flex w-fit items-center gap-3" aria-label="SmartKos, kembali ke beranda">
                <span class="grid h-12 w-12 place-items-center rounded-2xl bg-white p-1.5 shadow-xl shadow-black/25">
                    <img src="{{ asset('images/logo.png') }}" alt="" class="h-full w-full object-contain">
                </span>
                <span class="text-xl font-bold">SmartKos</span>
            </a>

            <div>
                <h2 class="max-w-md text-4xl font-bold leading-tight tracking-tight xl:text-5xl">
                    Hidup kos, lebih rapi.
                </h2>
                <p class="mt-4 max-w-md text-base leading-7 text-indigo-100/90">
                    Atur sewa, uang, jadwal, dan kebutuhan harianmu di satu tempat.
                </p>
                <ul class="mt-8 space-y-3 text-sm text-indigo-50">
                    @foreach (['Anggaran dan pengeluaran bulanan', 'Tugas, jadwal, dan pengingat', 'Sewa, pembayaran, dan asisten KostBot'] as $point)
                        <li class="flex items-center gap-3">
                            <span class="grid h-6 w-6 place-items-center rounded-full bg-blue-600 text-white">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                            {{ $point }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <img class="cloud-auth-house" src="{{ asset('images/cloud-house.svg') }}" alt="" width="260" height="220">
            <p class="text-xs text-indigo-200/70">Ruang harianmu.</p>
        </aside>

        <section class="grid place-items-center p-4 sm:p-8">
            <div class="w-full max-w-md club-auth-form">
                <a href="{{ route('home') }}" class="club-auth-back"><x-ui-icon name="arrow-left" size="19"/> Beranda</a>
                <a href="{{ route('home') }}" class="mb-6 flex items-center justify-center gap-3 lg:hidden">
                    <img src="{{ asset('images/logo.png') }}" alt="" width="44" height="44" class="h-11 w-11 rounded-xl object-contain">
                    <span class="brand-text text-xl font-bold">SmartKos</span>
                </a>

                <div class="card card-pad shadow-xl shadow-indigo-900/5 sm:p-8">
                    @yield('content')
                </div>
            </div>
        </section>
    </main>
</body>

</html>
