@extends('layouts.app')

@section('title', 'Tugas')

@section('content')
    <livewire:tasks.task-board />
    <livewire:tasks.task-form />
@endsection
