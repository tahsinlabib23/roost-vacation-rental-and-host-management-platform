@extends('layouts.app')

@section('title', 'My stays')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bookings.css') }}">
@endpush

@section('content')
    <div class="dashboard-content booking-page">
        <header class="page-header">
            <div>
                <p class="eyebrow">Your itinerary</p>
                <h1>My stays</h1>
                <p class="page-intro">Your requests, upcoming stays and past trips.</p>
            </div>
            <a class="button button-primary" href="{{ route('properties.index') }}">Find a place <span aria-hidden="true">→</span></a>
        </header>

        <section class="section-block" aria-labelledby="current-heading">
            <div class="section-heading"><h2 id="current-heading">Requests and upcoming stays</h2></div>
            @if ($current->isEmpty())
                <div class="table-shell">
                    <div class="empty-state">
                        <h3>Nothing planned yet.</h3>
                        <p>Find a place you like and choose your dates.</p>
                    </div>
                </div>
            @else
                @include('bookings.partials.table', ['bookings' => $current])
            @endif
        </section>

        @if ($past->isNotEmpty())
            <section class="section-block" aria-labelledby="past-heading">
                <div class="section-heading"><h2 id="past-heading">Past and cancelled</h2></div>
                @include('bookings.partials.table', ['bookings' => $past])
                {{ $past->links('bookings.partials.pagination') }}
            </section>
        @endif
    </div>
@endsection
