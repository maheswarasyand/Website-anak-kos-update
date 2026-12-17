@extends('layouts.app')

@section('title', 'Tagihan')

@section('content')
    <div class="space-y-6">
        <x-cloud-feature-header group="Keuangan" title="Tagihan pribadi" subtitle="Catat tagihan rutin dan tandai pembayaran yang sudah dilakukan." icon="bill" />

        <div class="desk-notice">Tagihan di sini untuk catatan pribadi. Tagihan resmi dari pengajuan sewa tersedia di <a class="desk-back" href="{{ route('rentals.index') }}">Sewa & pembayaran <x-ui-icon name="arrow-right" size="14" /></a>.</div>
        <livewire:bills.bill-list />
        <livewire:bills.bill-form />
    </div>
@endsection
