@extends('layouts.app')

@section('title', 'Percakapan')

@section('content')
    <div class="space-y-6">
        <x-page-header title="Percakapan" subtitle="Simpan catatan dan ide dalam percakapan yang bisa kamu buka kembali."
            icon="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />

        <div class="grid min-h-[65vh] gap-5 xl:grid-cols-[280px_minmax(0,1fr)]">
            <livewire:chat.chat-sidebar />
            <livewire:chat.chat-window />
        </div>
    </div>
@endsection
