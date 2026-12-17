@extends('layouts.app')

@section('title', 'Persediaan')

@section('content')
    <div class="space-y-6">
        <x-cloud-feature-header group="Kebutuhan kos" title="Stok bahan" subtitle="Cek persediaan dan prioritaskan bahan yang hampir habis." icon="cube" />

        <livewire:inventory.inventory-list />
        <livewire:inventory.inventory-form />
    </div>
@endsection
