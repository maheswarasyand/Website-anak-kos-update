@extends('layouts.app')

@section('title', 'Persediaan')

@section('content')
    <div class="space-y-6">
        <x-page-header title="Persediaan" subtitle="Pantau stok kebutuhan dan ketahui barang yang hampir habis."
            icon="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />

        <livewire:inventory.inventory-list />
        <livewire:inventory.inventory-form />
    </div>
@endsection
