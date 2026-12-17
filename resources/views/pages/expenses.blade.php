@extends('layouts.app')

@section('title', 'Pengeluaran')

@section('content')
    <x-cloud-feature-header group="Keuangan" title="Pengeluaran" subtitle="Catat transaksi, pilih periode, dan cek kategori pengeluaran." icon="receipt" />
    <livewire:expenses.expense-list />
    <livewire:expenses.expense-form />
@endsection
