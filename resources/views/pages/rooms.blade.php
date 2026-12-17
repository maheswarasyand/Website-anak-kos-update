@extends('layouts.public-explorer')

@section('title', 'Cari Kos 3D')

@section('content')
    <x-page-header title="Cari Kos 3D" breadcrumb="Jelajahi kos"
        subtitle="Bandingkan harga, cek ketersediaan, dan jelajahi kamar sebelum menentukan pilihan."
        :icon="'M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9'" />

    <div class="sk-demo-strip"><x-ui-icon name="cube" size="22" /><div><strong>Ingin mencoba dulu?</strong><span>Model gedung contoh selalu tersedia, tanpa perlu data kos.</span></div><a href="{{ route('rooms.demo') }}" class="btn-secondary">Buka demo 3D <x-ui-icon name="arrow-right" size="16" /></a></div>
    <livewire:rooms.kos-explorer />
@endsection
