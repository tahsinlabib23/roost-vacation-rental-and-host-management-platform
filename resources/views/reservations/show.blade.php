@extends('layouts.app')

@section('title', 'Reservation for '.$booking->guest->name)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bookings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cancellations.css') }}">
    <link rel="stylesheet" href="{{ asset('css/reservations.css') }}">
    <link rel="stylesheet" href="{{ asset('css/check-in.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cleaning.css') }}">
    <link rel="stylesheet" href="{{ asset('css/notifications.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/check-in.js') }}" defer></script>
@endpush

@section('content')
    <div class="dashboard-content booking-page">
        <a class="booking-back" href="{{ route('host.reservations.index') }}">← Reservations</a>
        <header class="page-header">
            <div>
                <p class="eyebrow">Reservation #{{ $booking->id }}</p>
                <h1>{{ $booking->guest->name }}</h1>
                <p class="page-intro">{{ $booking->property->title }} · {{ $booking->check_in->format('M j') }} – {{ $booking->check_out->format('M j, Y') }}</p>
            </div>
            <span class="status-pill status-{{ $booking->status }}">{{ $booking->status_label }}</span>
        </header>

        @if (session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif
        @error('reservation')
            <div class="booking-errors reservation-error" role="alert">{{ $message }}</div>
        @enderror

        <div class="booking-layout">
            <div class="reservation-stack">
                @include('reservations.partials.actions')
                @include('cancellations.partials.booking', ['allowCancellation' => false])
                @if ($canWriteReview)
                    <section class="booking-card">
                        <a class="button button-primary" href="{{ route('reviews.create', $booking) }}">Review your guest</a>
                    </section>
                @endif
                @include('check-in.partials.host-code')
                @include('cleaning.partials.reservation-card')
                @include('notifications.partials.reservation-card')

                <section class="booking-card" aria-labelledby="stay-heading">
                    <h2 id="stay-heading">The stay</h2>
                    <dl class="booking-facts">
                        <div><dt>Place</dt><dd>{{ $booking->property->title }}</dd></div>
                        <div><dt>Check-in</dt><dd>{{ $booking->check_in->format('l, M j, Y') }}</dd></div>
                        <div><dt>Check-out</dt><dd>{{ $booking->check_out->format('l, M j, Y') }}</dd></div>
                        <div><dt>Guests</dt><dd>{{ $booking->guest_count }}</dd></div>
                    </dl>
                    @if ($booking->guest_message)
                        <h3>Message from the guest</h3>
                        <p class="booking-prose">{{ $booking->guest_message }}</p>
                    @endif
                </section>

                <section class="booking-card" aria-labelledby="price-heading">
                    <h2 id="price-heading">Price</h2>
                    @include('bookings.partials.price')
                </section>

                @if (in_array($booking->status, ['confirmed', 'completed', 'cancelled'], true))
                    <section class="booking-card">
                        <h2>Issues &amp; mediation</h2>
                        <p class="booking-note">File a damage claim, house rules report, or escalate a booking dispute to Roost mediation.</p>
                        <a class="button button-secondary" href="{{ route('disputes.index', ['booking_id' => $booking->id]) }}">Open dispute &rarr;</a>
                    </section>
                @endif

                @include('reservations.partials.timeline')
            </div>

            @include('reservations.partials.guest-profile')
        </div>
    </div>
@endsection
