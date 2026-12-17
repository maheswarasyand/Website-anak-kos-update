@extends('layouts.app')

@section('title', 'Anggaran')

@section('content')
    <x-cloud-feature-header group="Keuangan" title="Anggaran" subtitle="Rencanakan uangmu per bulan dan pantau sisa anggaran." icon="wallet" />
    <livewire:budgets.budget-list />
    <livewire:budgets.budget-form />
@endsection
