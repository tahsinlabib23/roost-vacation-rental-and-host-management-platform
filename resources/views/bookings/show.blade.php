@extends('layouts.app')

@section('title', 'Your stay at '.$booking->property->title)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bookings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cancellations.css') }}">
    <link rel="stylesheet" href="{{ asset('css/check-in.css') }}">
    <link rel="stylesheet" href="{{ asset('css/stay-details.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/check-in.js') }}" defer></script>
@endpush

@section('content')
    <div class="dashboard-content booking-page stay-details-page">
        <header class="page-header stay-details-header">
            <div>
                <p class="eyebrow">Your travel plans</p>
                <h1>Your booking</h1>
                <p class="page-intro">Stay details, booked terms and everything you need for arrival.</p>
            </div>
            <a class="booking-back stay-back" href="{{ route('bookings.index') }}">← My stays</a>
        </header>

        <section class="stay-property" aria-label="Booked property">
            <div class="property-art stay-property-image">@include('bookings.partials.property-art', ['property' => $booking->property])</div>
            <div class="stay-property-info"><p class="eyebrow">Booking #{{ $booking->id }}</p><h2>{{ $booking->property->title }}</h2><p>{{ $booking->property->location }}</p><span>Hosted by <strong>{{ $booking->property->host->name }}</strong></span></div>
            <div class="stay-property-status"><span class="status-pill status-{{ $booking->status }}">{{ $booking->status_label }}</span><span>{{ $booking->nights }} {{ str('night')->plural($booking->nights) }} · {{ $booking->guest_count }} {{ str('guest')->plural($booking->guest_count) }}</span></div>
        </section>

        @if (session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif

        @if ($booking->status === 'pending' && $booking->expires_at)
            <p class="booking-callout">The host has until <strong>{{ $booking->expires_at->format('M j, g:i A') }}</strong> to answer. These dates are held for you until then.</p>
        @elseif ($booking->request_expired)
            <p class="booking-callout">The host did not answer in time, so this request was cancelled.</p>
        @elseif ($booking->status === 'rejected')
            <div class="booking-callout">
                <strong>The host declined this request.</strong>
                @if ($booking->decline_reason)<p class="booking-prose">{{ $booking->decline_reason }}</p>@endif
            </div>
        @endif

        <div class="booking-layout">
            <section class="booking-card" aria-labelledby="stay-heading">
                <p class="eyebrow">The essentials</p><h2 id="stay-heading">Your stay</h2>
                <dl class="booking-facts stay-facts">
                    <div><dt>Check-in</dt><dd>{{ $booking->check_in->format('l, M j, Y') }}</dd></div>
                    <div><dt>Check-out</dt><dd>{{ $booking->check_out->format('l, M j, Y') }}</dd></div>
                    <div><dt>Guests</dt><dd>{{ $booking->guest_count }}</dd></div>
                    @if ($booking->confirmed_at)<div><dt>Confirmed</dt><dd>{{ $booking->confirmed_at->format('M j, Y, g:i A') }}</dd></div>@endif
                </dl>
                @if ($booking->guest_message)
                    <h3 class="stay-message-heading">Your message to the host</h3>
                    <p class="booking-prose">{{ $booking->guest_message }}</p>
                @endif
            </section>

            <section class="booking-card" aria-labelledby="price-heading">
                <p class="eyebrow">Booking total</p><h2 id="price-heading">Price breakdown</h2>
                @include('bookings.partials.price')
                <p class="booking-note stay-price-note">Cancellation refunds are calculated from this total after discounts.</p>
            </section>
        </div>

        @include('cancellations.partials.booking', ['allowCancellation' => true])

        @if ($canWriteReview)
            <section class="section-block stay-review-prompt">
                <div><p class="eyebrow">Share your experience</p><h2>How was your stay?</h2><p class="booking-note">Review your host and the place you stayed.</p></div>
                <a class="button button-primary" href="{{ route('reviews.create', $booking) }}">Review your host and stay</a>
            </section>
        @endif

        @can('viewCheckIn', $booking)
            <section class="section-block" aria-labelledby="check-in-heading">
                <div class="section-heading">
                    <h2 id="check-in-heading">Digital check-in</h2>
                    <a class="booking-link" href="{{ route('bookings.check-in', $booking) }}">Printable version <span aria-hidden="true">→</span></a>
                </div>
                @include('check-in.partials.guest-details')
            </section>
        @endcan

        @if (in_array($booking->status, ['confirmed', 'completed', 'cancelled'], true))
            <section class="section-block stay-review-prompt">
                <div><p class="eyebrow">Need help with this stay?</p><h2>Report an issue or dispute</h2><p class="booking-note">Open a formal complaint, billing dispute, or request administrator mediation.</p></div>
                <a class="button button-secondary" href="{{ route('disputes.index', ['booking_id' => $booking->id]) }}">Open dispute &rarr;</a>
            </section>
        @endif
    </div>
@endsection
