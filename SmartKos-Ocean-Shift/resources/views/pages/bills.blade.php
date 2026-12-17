@extends('layouts.app')

@section('title', 'Tagihan')

@section('content')
    <div class="space-y-6">
        <x-page-header title="Tagihan" breadcrumb="Keuangan" subtitle="Pantau sewa kos dan tagihan rutin. Pengingat dikirim otomatis sebelum jatuh tempo."
            icon="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />

        <livewire:bills.bill-list />
        <livewire:bills.bill-form />
    </div>
@endsection
