@extends('layouts.app')

@section('title', 'Anggaran')

@section('content')
    <livewire:budgets.budget-list />
    <livewire:budgets.budget-form />
@endsection
