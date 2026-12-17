@extends('layouts.guest')

@section('title', 'Daftar')

@section('content')
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-slate-900">Buat akun</h1>
        <p class="mt-1 text-sm text-slate-500">Daftar untuk mulai mengisi dan mengelola data pribadimu.</p>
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
                <button type="button" class="absolute inset-y-0 right-3 my-auto h-fit text-xs font-semibold text-indigo-600"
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
                <button type="button" class="absolute inset-y-0 right-3 my-auto h-fit text-xs font-semibold text-indigo-600"
                    data-password-toggle aria-controls="password_confirmation" aria-pressed="false">Tampilkan</button>
            </div>
        </div>

        <button type="submit" class="btn-primary w-full justify-center">Daftar dan masuk</button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-500">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-semibold text-indigo-600 hover:text-indigo-700">Masuk</a>
    </p>
@endsection
