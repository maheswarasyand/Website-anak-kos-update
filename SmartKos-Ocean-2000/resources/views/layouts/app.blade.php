<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', $title ?? config('app.name'))@hasSection('title') · {{ config('app.name') }}@endif</title>

    @include('partials.pwa-head')
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/smartkos-ui.css') }}">

    @livewireStyles
</head>

<body class="app-body sk-workspace h-full text-[#171717] antialiased" x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false">
    <a href="#konten-utama"
        class="sr-only z-[60] rounded-xl bg-white px-4 py-2 text-sm font-semibold text-indigo-700 shadow-lg focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Lewati ke konten</a>

    <div
        class="sk-shell min-h-screen">
        <div class="fixed inset-0 z-30 bg-slate-950/30 backdrop-blur-[2px] lg:hidden" x-show="sidebarOpen"
            x-transition.opacity @click="sidebarOpen = false" x-cloak></div>

        <aside
            id="sk-sidebar" class="sk-sidebar fixed inset-y-0 left-0 z-40 w-[260px] transition-transform duration-200 ease-out lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
            @include('components.sidebar')
        </aside>

        <div class="sk-content lg:pl-[260px]">
            <livewire:topbar />

            <main id="konten-utama" class="sk-main mx-auto max-w-[1500px] px-4 py-6 sm:px-6 lg:px-8">
                @yield('content')
                {{ $slot ?? '' }}
            </main>
        </div>
    </div>

    @auth
        @include('components.mobile-nav')
        @unless (request()->routeIs('chat.index'))
            <livewire:chat.chat-widget />
        @endunless
    @endauth

    @livewireScripts
</body>

</html>
