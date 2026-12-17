@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-slate-900">Masuk ke akunmu</h1>
        <p class="mt-1 text-sm text-slate-500">Masuk untuk mengelola aktivitas dan data kosmu.</p>
    </div>

    @if (str_contains((string) session('url.intended'), '/admin'))
        <div class="mb-5 rounded-2xl border border-indigo-100 bg-indigo-50 p-3.5 text-sm leading-6 text-indigo-900" role="status">
            <p class="font-semibold">Masuk untuk membuka panel admin</p>
            <p class="text-indigo-800/90">Gunakan akun yang berstatus admin. Setelah masuk, kamu langsung diarahkan ke panel admin.</p>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" class="input"
                autocomplete="username" required autofocus>
            @error('email')
                <p class="error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="label">Kata sandi</label>
            <div class="relative">
                <input id="password" name="password" type="password" class="input pr-24"
                    autocomplete="current-password" data-password-input required>
                <button type="button" class="absolute inset-y-0 right-3 my-auto h-fit text-xs font-semibold text-indigo-600"
                    data-password-toggle aria-controls="password" aria-pressed="false">Tampilkan</button>
            </div>
            @error('password')
                <p class="error">{{ $message }}</p>
            @enderror
        </div>

        <label for="remember" class="flex items-center gap-2 text-sm text-slate-600">
            <input id="remember" name="remember" type="checkbox" value="1"
                class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
            Ingat saya
        </label>

        <button type="submit" class="btn-primary w-full justify-center">Masuk</button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-500">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:text-indigo-700">Daftar di sini</a>
    </p>

    <p class="mt-3 text-center text-xs text-slate-400">
        <a href="{{ route('home') }}" class="hover:text-indigo-700">&larr; Kembali ke beranda</a>
        <span aria-hidden="true"> · </span>
        Admin? Masuk di sini juga.
    </p>
@endsection
