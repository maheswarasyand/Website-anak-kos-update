@extends('layouts.app')

@section('title', 'Daftar Belanja')

@section('content')
    <div class="space-y-6">
        <x-cloud-feature-header group="Kebutuhan kos" title="Daftar belanja" subtitle="Pilih daftar, cek estimasi, dan tandai belanja yang selesai." icon="cart" />

        <livewire:shopping.shopping-lists />
    </div>
@endsection
