@extends('layouts.app')

@section('title', 'Pengingat')

@section('content')
    <div class="space-y-6">
        <x-cloud-feature-header group="Agenda" title="Pengingat" subtitle="Pantau hal penting dan tandai yang sudah selesai." icon="bell" />

        <livewire:reminders.reminder-list />
        <livewire:reminders.reminder-form />
    </div>
@endsection
