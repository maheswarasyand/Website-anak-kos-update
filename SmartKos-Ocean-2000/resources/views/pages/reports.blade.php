@extends('layouts.app')

@section('title', 'Laporan')

@section('content')
    <div class="space-y-6">
        <x-page-header title="Laporan keuangan" breadcrumb="Keuangan"
            subtitle="Lihat ringkasan bulananmu, pembagian per kategori, lalu unduh sebagai PDF atau Excel."
            icon="M9 17v-6m3 6V7m3 10v-4M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z" />

        <livewire:reports.report-view />
    </div>
@endsection
