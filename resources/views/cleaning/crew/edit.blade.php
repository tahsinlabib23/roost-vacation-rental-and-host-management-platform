@extends('layouts.app')

@section('title', 'Edit '.$cleaner->name)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bookings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cleaning.css') }}">
@endpush

@section('content')
    <div class="dashboard-content booking-page cleaning-editor">
        <a class="booking-back" href="{{ route('host.cleaners.index') }}">← Cleaning crew</a>
        <header class="page-header">
            <div>
                <p class="eyebrow">Cleaning crew</p>
                <h1>{{ $cleaner->name }}</h1>
            </div>
        </header>
        <form class="booking-card booking-form" method="POST" action="{{ route('host.cleaners.update', $cleaner) }}">
            @csrf @method('PATCH')
            @include('cleaning.crew.form')
            <div><button class="button button-primary" type="submit">Save changes <span aria-hidden="true">→</span></button></div>
        </form>
    </div>
@endsection
