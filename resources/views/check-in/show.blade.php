@extends('layouts.app')

@section('title', 'Check-in for '.$booking->property->title)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bookings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/check-in.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/check-in.js') }}" defer></script>
@endpush

@section('content')
    <div class="dashboard-content booking-page check-in-sheet">
        <a class="booking-back" href="{{ route('bookings.show', $booking) }}">← Your stay</a>
        <header class="page-header">
            <div>
                <p class="eyebrow">Digital check-in · Booking #{{ $booking->id }}</p>
                <h1>{{ $booking->property->title }}</h1>
                <p class="page-intro">{{ $booking->check_in->format('M j') }} – {{ $booking->check_out->format('M j, Y') }} · Hosted by {{ $booking->property->host->name }}</p>
            </div>
            <button class="button button-primary" type="button" data-print hidden>Print</button>
        </header>
        @include('check-in.partials.guest-details')
    </div>
@endsection
