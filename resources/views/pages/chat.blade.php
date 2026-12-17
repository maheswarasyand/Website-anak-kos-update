@extends('layouts.app')

@section('title', 'Percakapan')

@section('content')
    <div class="space-y-6">
        <x-cloud-feature-header group="Bantuan" title="KostBot" subtitle="Tanya soal kebutuhan kos atau minta bantuan mencatat kegiatan." icon="chat" />

        <div class="sk-chat-layout grid min-h-[65vh] gap-5 xl:grid-cols-[280px_minmax(0,1fr)]">
            <livewire:chat.chat-sidebar />
            <livewire:chat.chat-window />
        </div>
    </div>
@endsection
