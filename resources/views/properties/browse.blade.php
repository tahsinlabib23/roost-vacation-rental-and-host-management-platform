@extends('layouts.app')

@section('title', 'Find a place')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bookings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/published-reviews.css') }}">
@endpush

@section('content')
    <div class="dashboard-content booking-page">
        <header class="page-header">
            <div>
                <p class="eyebrow">Plan your next stay</p>
                <h1>Find a place</h1>
                <p class="page-intro">Book instantly, or send the host a request.</p>
            </div>
        </header>

        @if ($properties->isEmpty())
            <div class="table-shell">
                <div class="empty-state">
                    <h3>No places are available yet.</h3>
                    <p>Published places will appear here.</p>
                </div>
            </div>
        @else
            <div class="booking-place-grid">
                @foreach ($properties as $property)
                    <article class="property-card">
                        <div class="property-art">
                            @include('bookings.partials.property-art', ['property' => $property])
                            @if ($property->instant_book)<span class="status-pill">Instant Book</span>@endif
                        </div>
                        <div class="property-details">
                            <h3>{{ $property->title }}</h3>
                            <p>{{ $property->location }}</p>
                            <a class="listing-review-score" href="{{ route('published-reviews.property', $property) }}"><span aria-hidden="true">★</span> {{ $property->review_count ? number_format($property->review_average, 1).' / 5' : 'No reviews yet' }} @if ($property->review_count)<span>({{ $property->review_count }} {{ str('review')->plural($property->review_count) }})</span>@endif</a>
                            <div class="property-meta"><strong>৳{{ number_format((float) $property->nightly_rate) }}</strong><span>per night</span><span class="guest-capacity">{{ $property->guest_capacity }} guests</span></div>
                            <a class="booking-link" href="{{ route('properties.show', $property) }}" aria-label="View {{ $property->title }}">View place <span aria-hidden="true">→</span></a>
                        </div>
                    </article>
                @endforeach
            </div>
            {{ $properties->links('bookings.partials.pagination') }}
        @endif
    </div>
@endsection
