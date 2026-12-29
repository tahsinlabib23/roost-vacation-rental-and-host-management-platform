@extends('layouts.app')

@section('title', 'My stays')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bookings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/my-stays.css') }}">
@endpush

@section('content')
    <div class="dashboard-content booking-page stays-page">
        <header class="stays-header">
            <div>
                <p class="eyebrow">Your travel plans</p>
                <h1>My stays</h1>
                <p>Keep track of your requests, upcoming trips and previous stays.</p>
            </div>
            <a class="button button-primary" href="{{ route('properties.index') }}">Find a place <span aria-hidden="true">→</span></a>
        </header>

        <nav class="stays-tabs" aria-label="Stay categories">
            @foreach (['current' => 'Requests and upcoming stays', 'past' => 'Past and cancelled'] as $key => $label)
                <a href="{{ route('bookings.index', ['section' => $key, 'q' => $search ?: null]) }}"
                   class="stays-tab {{ $section === $key ? 'is-active' : '' }}"
                   @if ($section === $key) aria-current="page" @endif>
                    {{ $label }} <span>{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>

        <section class="stays-panel" aria-labelledby="stays-heading">
            <div class="stays-panel-header">
                <div>
                    <h2 id="stays-heading">{{ $section === 'current' ? 'Requests and upcoming stays' : 'Past and cancelled' }}</h2>
                    <p>{{ $section === 'current' ? 'Everything you are planning or enjoying right now.' : 'Your previous trips, cancellations and closed requests.' }}</p>
                </div>
                <span class="stays-count">{{ $bookings->count() }} {{ $bookings->count() === 1 ? 'stay' : 'stays' }}{{ $search !== '' ? ' found' : '' }}</span>
            </div>
            <form class="stays-search" method="GET" action="{{ route('bookings.index') }}">
                <input type="hidden" name="section" value="{{ $section }}">
                <div>
                    <label for="stay-search">Find a stay</label>
                    <input id="stay-search" type="search" name="q" value="{{ $search }}" maxlength="150" placeholder="Search by place name or host email">
                </div>
                <button class="button button-primary" type="submit">Search stays</button>
                @if ($search !== '')
                    <a class="button button-secondary" href="{{ route('bookings.index', ['section' => $section]) }}">Clear</a>
                @endif
            </form>
            @error('q') <p role="alert">{{ $message }}</p> @enderror

            <div class="stays-scroll" id="stays-{{ $section }}" role="region" aria-label="{{ $section === 'current' ? 'Requests and upcoming stays' : 'Past and cancelled' }} list" tabindex="0">
                @forelse ($bookings as $booking)
                    <article class="stay-card">
                        <div class="stay-card-top">
                            <div>
                                <p class="stay-reference">Booking #{{ $booking->id }}</p>
                                <h3><a href="{{ route('bookings.show', $booking) }}">{{ $booking->property->title }}</a></h3>
                                <p class="stay-location">{{ $booking->property->location }}</p>
                            </div>
                            <span class="status-pill status-{{ $booking->status }}">{{ $booking->status_label }}</span>
                        </div>
                        <dl class="stay-details">
                            <div><dt>Check-in</dt><dd>{{ $booking->check_in->format('M j, Y') }}</dd></div>
                            <div><dt>Check-out</dt><dd>{{ $booking->check_out->format('M j, Y') }}</dd></div>
                            <div><dt>Guests</dt><dd>{{ $booking->guest_count }}</dd></div>
                            <div><dt>Booking total</dt><dd>৳{{ number_format((float) $booking->total_amount, 2) }}</dd></div>
                        </dl>
                        <div class="stay-card-footer">
                            <div class="stay-host"><strong>{{ $booking->property->host->name }}</strong><span>{{ $booking->property->host->email }}</span></div>
                            <a class="button button-secondary" href="{{ route('bookings.show', $booking) }}" aria-label="View stay at {{ $booking->property->title }}">View stay <span aria-hidden="true">→</span></a>
                        </div>
                    </article>
                @empty
                    <div class="stays-empty">
                        <span aria-hidden="true">⌂</span>
                        <h3>{{ $search !== '' ? 'No matching stays' : ($section === 'current' ? 'Your next trip starts here' : 'No past stays yet') }}</h3>
                        <p>{{ $search !== '' ? 'Try another place name or host email, or clear your search.' : ($section === 'current' ? 'When you request or book a place, it will appear here.' : 'Previous stays and closed requests will appear here.') }}</p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>
@endsection
