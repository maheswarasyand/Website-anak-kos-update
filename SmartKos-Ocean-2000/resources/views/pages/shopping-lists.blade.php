@extends('layouts.app')

@section('title', 'Daftar Belanja')

@section('content')
    <div class="space-y-6">
        <x-page-header title="Daftar Belanja" subtitle="Susun kebutuhan belanja, catat estimasi biaya, dan tandai barang yang sudah dibeli."
            icon="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />

        <livewire:shopping.shopping-lists />
    </div>
@endsection
