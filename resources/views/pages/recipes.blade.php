@extends('layouts.app')

@section('title', 'Resep')

@section('content')
    <div class="space-y-6">
        <x-cloud-feature-header group="Kebutuhan kos" title="Resep" subtitle="Temukan ide masakan sesuai bahan dan waktu yang tersedia." icon="book" />

        <div class="sk-recipe-shell">
            <livewire:recipes.recipe-list />
            @auth
                <aside class="sk-stock-suggest"><livewire:recipes.stock-suggestions /></aside>
            @endauth
        </div>
        <livewire:recipes.recipe-detail />
    </div>
@endsection
