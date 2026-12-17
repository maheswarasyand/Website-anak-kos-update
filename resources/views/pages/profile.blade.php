@extends('layouts.app')

@section('title', 'Profil')

@section('content')
    <div class="sk-profile-layout mx-auto max-w-5xl space-y-6">
        <x-cloud-feature-header group="Akun" title="Profil akun" subtitle="Kelola foto profil, informasi akun, dan kata sandi." icon="home" />

        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data"
            class="sk-profile-form card card-pad space-y-6 sm:p-8">
            @csrf
            @method('PATCH')

            <section class="sk-profile-avatar flex flex-col gap-4 sm:flex-row sm:items-center">
                <div class="grid h-20 w-20 shrink-0 place-items-center">
                    <img id="avatar-preview" src="{{ $avatarUrl ?? '' }}" alt="Pratinjau avatar {{ $user->name }}"
                        data-avatar-preview data-avatar-original="{{ $avatarUrl ?? '' }}"
                        @if (!$avatarUrl) hidden @endif
                        class="h-20 w-20 rounded-full border border-slate-200 object-cover">
                    <span data-avatar-placeholder @if ($avatarUrl) hidden @endif
                        class="grid h-20 w-20 place-items-center rounded-full bg-gradient-to-br from-indigo-600 to-violet-500 text-2xl font-semibold text-white">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </span>
                </div>
                <div class="flex-1 space-y-2">
                    <label for="avatar" class="label">Foto avatar</label>
                    <input id="avatar" name="avatar" type="file" accept="image/png,image/jpeg,image/webp"
                        class="input text-sm" aria-describedby="avatar-help" data-avatar-input>
                    <div class="flex items-center gap-3">
                        <p id="avatar-help" class="text-xs text-slate-500">
                            JPG, PNG, atau WebP, maksimal 2 MB. Pratinjau foto baru muncul setelah dipilih dan hanya
                            diterapkan setelah kamu menekan Simpan perubahan.
                        </p>
                        <button type="button" data-avatar-reset hidden
                            class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                            Batalkan pilihan
                        </button>
                    </div>
                    <p data-avatar-status aria-live="polite" class="text-xs font-medium text-indigo-600" hidden></p>
                    @if ($errors->has('avatar'))
                        <p class="error" role="alert">{{ $errors->first('avatar') }}</p>
                    @endif
                </div>
            </section>

            <div>
                <label for="name" class="label">Nama</label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" class="input"
                    autocomplete="name" required>
                @error('name')
                    <p class="error">{{ $message }}</p>
                @enderror
            </div>

            <div class="sk-profile-password border-t border-slate-200 pt-6">
                <h3 class="text-base font-semibold text-slate-900">Ganti kata sandi</h3>
                <p class="mt-1 text-sm text-slate-500">
                    Kosongkan kata sandi baru jika tidak ingin menggantinya. Kata sandi saat ini hanya diperiksa jika
                    kamu mengisi kata sandi baru.
                </p>
            </div>

            <div>
                <label for="current_password" class="label">Kata sandi saat ini</label>
                <div class="relative">
                    <input id="current_password" name="current_password" type="password" class="input pr-24"
                        autocomplete="current-password" data-password-input>
                    <button type="button"
                        class="absolute inset-y-0 right-3 my-auto h-fit text-xs font-semibold text-indigo-600"
                        data-password-toggle aria-controls="current_password" aria-pressed="false">Tampilkan</button>
                </div>
                @error('current_password')
                    <p class="error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="label">Kata sandi baru</label>
                <div class="relative">
                    <input id="password" name="password" type="password" class="input pr-24" autocomplete="new-password"
                        data-password-input>
                    <button type="button"
                        class="absolute inset-y-0 right-3 my-auto h-fit text-xs font-semibold text-indigo-600"
                        data-password-toggle aria-controls="password" aria-pressed="false">Tampilkan</button>
                </div>
                @error('password')
                    <p class="error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="label">Konfirmasi kata sandi baru</label>
                <div class="relative">
                    <input id="password_confirmation" name="password_confirmation" type="password" class="input pr-24"
                        autocomplete="new-password" data-password-input>
                    <button type="button"
                        class="absolute inset-y-0 right-3 my-auto h-fit text-xs font-semibold text-indigo-600"
                        data-password-toggle aria-controls="password_confirmation" aria-pressed="false">Tampilkan</button>
                </div>
            </div>

            <div class="sk-profile-save flex justify-end border-t border-slate-200 pt-5">
                <button type="submit" class="btn-primary">Simpan perubahan</button>
            </div>
        </form>
    </div>
@endsection
