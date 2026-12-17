@extends('layouts.app')

@section('title', 'Jadwal')

@section('content')
    <div class="space-y-6">
        <x-page-header title="Jadwal" subtitle="Atur rutinitas dan kegiatan penting dalam satu kalender."
            icon="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />

        <livewire:schedules.schedule-calendar />
        <livewire:schedules.schedule-form />
    </div>
@endsection
