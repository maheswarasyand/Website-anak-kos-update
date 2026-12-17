@extends('layouts.app')

@section('title', 'Laporan')

@section('content')
    <div class="space-y-6">
        <x-cloud-feature-header group="Keuangan" title="Laporan keuangan" subtitle="Pelajari ringkasan bulanan dan unduh laporan PDF atau Excel." icon="chart" />

        <livewire:reports.report-view />
    </div>
@endsection
