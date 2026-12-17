@extends('layouts.app')

@section('title', 'Jadwal')

@section('content')
    <div class="space-y-6">
        <x-cloud-feature-header group="Agenda" title="Jadwal" subtitle="Lihat kegiatan seminggu dan atur waktu dengan nyaman." icon="calendar" />

        <livewire:schedules.schedule-calendar />
        <livewire:schedules.schedule-form />
    </div>
@endsection
