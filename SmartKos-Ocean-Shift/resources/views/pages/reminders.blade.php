@extends('layouts.app')

@section('title', 'Pengingat')

@section('content')
    <div class="space-y-6">
        <x-page-header title="Pengingat" subtitle="Catat hal penting dan pantau yang perlu segera diselesaikan."
            icon="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />

        <livewire:reminders.reminder-list />
        <livewire:reminders.reminder-form />
    </div>
@endsection
