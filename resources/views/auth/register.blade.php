@extends('layouts.guest')

@section('title', 'Daftar')

@section('content')
    <div class="auth-card-head mb-6">
        <span class="auth-mini-chip">Mulai di sini</span>
        <h1 class="text-2xl font-bold text-slate-900 sm:text-[1.75rem]">Buat akun baru</h1>
        <p class="mt-2 text-[15px] leading-7 text-slate-500">Satu akun untuk hunian, keuangan, dan agenda harianmu.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <div>
            <label for="name" class="label">Nama</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" class="input"
                autocomplete="name" required autofocus>
            @error('name')
                <p class="error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" class="input"
                autocomplete="username" required>
            @error('email')
                <p class="error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="label">Kata sandi</label>
            <div class="relative">
                <input id="password" name="password" type="password" class="input pr-24" autocomplete="new-password"
                    data-password-input required>
                <button type="button" class="auth-toggle absolute inset-y-0 right-3 my-auto h-fit text-xs font-semibold text-indigo-600"
                    data-password-toggle aria-controls="password" aria-pressed="false">Tampilkan</button>
            </div>
            @error('password')
                <p class="error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="label">Konfirmasi kata sandi</label>
            <div class="relative">
                <input id="password_confirmation" name="password_confirmation" type="password" class="input pr-24"
                    autocomplete="new-password" data-password-input required>
                <button type="button" class="auth-toggle absolute inset-y-0 right-3 my-auto h-fit text-xs font-semibold text-indigo-600"
                    data-password-toggle aria-controls="password_confirmation" aria-pressed="false">Tampilkan</button>
            </div>
        </div>

        <button type="submit" class="btn-primary w-full justify-center">Daftar dan masuk</button>
    </form>

    <div class="auth-switch-block mt-6 space-y-3 text-center">
        <p class="text-sm text-slate-500">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-semibold text-indigo-600 hover:text-indigo-700">Masuk di sini</a>
        </p>

    </div>
@endsection
