@extends('layouts.app')

@section('title', 'Menu Mingguan')

@section('content')
    <div class="space-y-6">
        <x-cloud-feature-header group="Kebutuhan kos" title="Menu mingguan" subtitle="Rencanakan makan seminggu dan siapkan daftar bahan." icon="calendar" />

        <livewire:meals.weekly-planner />
    </div>
@endsection
