@extends('layouts.app')

@section('title', 'Your stay at '.$booking->property->title)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bookings.css') }}">
@endpush

@section('content')
    <div class="dashboard-content booking-page">
        <a class="booking-back" href="{{ route('bookings.index') }}">← My stays</a>
        <header class="page-header">
            <div>
                <p class="eyebrow">Booking #{{ $booking->id }}</p>
                <h1>{{ $booking->property->title }}</h1>
                <p class="page-intro">{{ $booking->property->location }} · Hosted by {{ $booking->property->host->name }}</p>
            </div>
            <span class="status-pill status-{{ $booking->status }}">{{ ucfirst($booking->status) }}</span>
        </header>

        @if (session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif

        @if ($booking->status === 'pending' && $booking->expires_at)
            <p class="booking-callout">The host has until <strong>{{ $booking->expires_at->format('M j, g:i A') }}</strong> to answer. These dates are held for you until then.</p>
        @elseif ($booking->request_expired)
            <p class="booking-callout">The host did not answer in time, so this request was cancelled.</p>
        @endif

        <div class="booking-layout">
            <section class="booking-card" aria-labelledby="stay-heading">
                <h2 id="stay-heading">Your stay</h2>
                <dl class="booking-facts">
                    <div><dt>Check-in</dt><dd>{{ $booking->check_in->format('l, M j, Y') }}</dd></div>
                    <div><dt>Check-out</dt><dd>{{ $booking->check_out->format('l, M j, Y') }}</dd></div>
                    <div><dt>Guests</dt><dd>{{ $booking->guest_count }}</dd></div>
                    @if ($booking->confirmed_at)<div><dt>Confirmed</dt><dd>{{ $booking->confirmed_at->format('M j, Y, g:i A') }}</dd></div>@endif
                </dl>
                @if ($booking->guest_message)
                    <h3>Your message to the host</h3>
                    <p class="booking-prose">{{ $booking->guest_message }}</p>
                @endif
            </section>

            <section class="booking-card" aria-labelledby="price-heading">
                <h2 id="price-heading">Price</h2>
                <dl class="booking-price">
                    <div><dt>{{ $booking->nights }} {{ str('night')->plural($booking->nights) }}</dt><dd>৳{{ number_format((float) ($booking->subtotal ?? $booking->total_amount), 2) }}</dd></div>
                    @if ((float) $booking->discount_amount > 0)
                        <div><dt>{{ $booking->promotionRedemption?->promotion?->name ?? 'Discount' }}</dt><dd class="booking-saving">−৳{{ number_format((float) $booking->discount_amount, 2) }}</dd></div>
                    @endif
                    <div class="booking-price-total"><dt>Total</dt><dd>৳{{ number_format((float) $booking->total_amount, 2) }}</dd></div>
                </dl>
            </section>
        </div>
    </div>
@endsection
