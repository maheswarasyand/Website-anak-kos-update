@extends('layouts.app')

@section('title', 'Cari Kos 3D')

@section('content')
    <x-page-header title="Cari Kos 3D" breadcrumb="Hunian"
        subtitle="Cari kos per daerah, bandingkan harga dan fasilitas, lalu jelajahi gedungnya dan masuk ke kamar dalam 3D."
        :icon="'M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9'" />

    <livewire:rooms.kos-explorer />
@endsection
