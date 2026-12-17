@extends('layouts.app')

@section('title', 'Menu Mingguan')

@section('content')
    <div class="space-y-6">
        <x-page-header title="Menu mingguan" breadcrumb="Gaya hidup"
            subtitle="Susun menu seminggu sesuai anggaran, lalu buat daftar belanja dari bahan yang belum ada di stokmu."
            icon="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />

        <livewire:meals.weekly-planner />
    </div>
@endsection
