@extends('layouts.app')

@section('title', 'Pengeluaran')

@section('content')
    <livewire:expenses.expense-list />
    <livewire:expenses.expense-form />
@endsection
