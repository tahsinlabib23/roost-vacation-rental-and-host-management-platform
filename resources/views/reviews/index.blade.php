@extends('layouts.app')
@section('title', 'Your reviews')
@push('styles')<link rel="stylesheet" href="{{ asset('css/reviews.css') }}">@endpush
@push('scripts')<script src="{{ asset('js/reviews.js') }}" defer></script>@endpush
@section('content')
<div class="dashboard-content review-page">
    <header class="page-header"><div><p class="eyebrow">Experiences worth sharing</p><h1>{{ match ($section) { 'written' => 'Reviews written', 'pending' => 'Pending reviews', 'received' => 'Reviews received', 'property' => $property->title.' reviews', default => 'Your reviews' } }}</h1><p class="page-intro">Feedback received, feedback shared, and stays ready to review.</p></div></header>
    @if ($section === 'property')
    <section class="review-personal-score" aria-label="Property average rating">
        <div><p class="eyebrow">{{ $property->title }} — Average property rating</p>
        <strong>{{ $property->property_review_count ? number_format($property->property_average, 1).' / 5' : 'No ratings yet' }}</strong></div>
        <p>Based on {{ $property->property_review_count }} {{ $property->property_review_count === 1 ? 'property review' : 'property reviews' }}</p>
    </section>
    @else
    <section class="review-personal-score" aria-label="Your personal rating">
        <div><p class="eyebrow">{{ $isHostReviewer ? 'Your host rating' : 'Your guest rating' }}</p>
        <strong>{{ $personalCount ? number_format($personalAverage, 1).' / 5' : 'No ratings yet' }}</strong></div>
        <p>{{ $personalCount }} {{ $personalCount === 1 ? 'review' : 'reviews' }} received</p>
    </section>
    @endif
    <nav class="review-actions review-navigation" aria-label="Review sections">
        <a class="button" href="{{ route('reviews.index') }}">Review overview</a>
        <a class="button" href="{{ route('reviews.received') }}">Reviews received</a>
        <a class="button" href="{{ route('reviews.written') }}">Reviews written</a>
        <a class="button" href="{{ route('reviews.pending') }}">Pending reviews</a>
    </nav>
    @if ($section !== 'overview')<a class="review-back" href="{{ route('reviews.index') }}">← Back to Reviews</a>@endif
    @if ($section !== 'overview')
        <form method="GET" class="review-search">
            <label for="review-filter">Search {{ $section === 'pending' ? 'stays' : 'reviews' }}</label>
            <input id="review-filter" name="q" type="search" value="{{ $search }}" placeholder="Search by property or person">
            <div class="review-actions"><button class="button button-primary" type="submit">Search</button><a class="button" href="{{ url()->current() }}">Clear</a></div>
        </form>
    @endif
    @if ($isHostReviewer && $section === 'overview')
        <section class="review-section" aria-labelledby="place-scores"><h2 id="place-scores">Your places’ ratings</h2>
            <p>Each property has its own rating, separate from your host rating.</p>
            <div class="review-search" data-review-search>
            <label for="review-property-search">Search or choose a property</label>
            <input id="review-property-search" type="search" placeholder="Property name or location" autocomplete="off" aria-controls="review-property-options" aria-expanded="false" data-review-search-input>
            <div id="review-property-options" class="review-search-options" hidden>
            @foreach ($propertyScores as $place)
                <a data-review-option href="{{ route('reviews.property', $place) }}">
                    <strong>{{ $place->title }}</strong>
                    <span class="review-option-location">{{ $place->location }}</span>
                    <span class="review-option-summary">
                        <span>{{ $place->property_review_count ? 'Average rating: '.number_format($place->property_average, 1).' / 5' : 'No ratings yet' }}</span>
                        <span>{{ $place->property_review_count }} {{ $place->property_review_count === 1 ? 'review' : 'reviews' }}</span>
                    </span>
                </a>
            @endforeach
                <p class="review-search-empty" role="status" data-review-no-results hidden>{{ $propertyScores->isEmpty() ? 'You have no properties yet.' : 'No matching properties.' }}</p>
            </div>
            </div>
        </section>
    @endif
    @if ($section === 'received')
    <section class="review-section" aria-labelledby="received"><h2 id="received">Reviews received {{ $isHostReviewer ? 'about you' : 'from hosts' }}</h2>
        @forelse ($received as $review)
            @include('reviews.partials.card', ['mode' => 'received'])
        @empty<p class="review-empty">{{ $search !== '' ? 'No received reviews match “'.$search.'”. Try another name or clear your search.' : 'No reviews received yet. Published feedback will appear here.' }}</p>@endforelse
        {{ $received->withQueryString()->fragment('received')->links('reviews.partials.pagination') }}
    </section>
    @endif
    @if ($section === 'property')
        <section class="review-section" aria-labelledby="property-feedback"><h2 id="property-feedback">{{ $property->title }} — Reviews</h2>
            <p>{{ $property->location }}</p>
            @forelse ($propertyFeedback as $review)
                @include('reviews.partials.card', ['mode' => 'property'])
            @empty<p class="review-empty">{{ $search !== '' ? 'No reviews for '.$property->title.' match “'.$search.'”. Try another guest name or clear your search.' : 'No reviews have been published for '.$property->title.' yet.' }}</p>@endforelse
            {{ $propertyFeedback->withQueryString()->fragment('property-feedback')->links('reviews.partials.pagination') }}
        </section>
    @endif
    @if ($section === 'written')
    <section class="review-section" aria-labelledby="written"><h2 id="written">Reviews written</h2>
        @forelse ($written as $review)
            @include('reviews.partials.card', ['mode' => 'written'])
        @empty<p class="review-empty">{{ $search !== '' ? 'No written reviews match “'.$search.'”. Try another name or clear your search.' : 'You have not written any reviews yet.' }}</p>@endforelse
        {{ $written->withQueryString()->fragment('written')->links('reviews.partials.pagination') }}
    </section>
    @endif
    @if ($section === 'pending')
    <section class="review-section" aria-labelledby="pending"><h2 id="pending">Stays ready to review</h2>
        <p>Review completed stays within one calendar month after checkout. Expired stays do not appear here.</p>
        @forelse ($pending as $booking)
            <article class="review-card review-pending"><div><h3>{{ $booking->property->title }}</h3>
            <p>{{ $isHostReviewer ? 'Guest: '.$booking->guest->name : 'Host: '.$booking->property->host->name }}</p>
            <p>{{ $booking->check_in->format('M j, Y') }} – {{ $booking->check_out->format('M j, Y') }}</p>
            <p class="review-help">Review by {{ $booking->review_deadline->format('M j, Y') }}</p></div>
            <a class="button button-primary" href="{{ route('reviews.create', $booking) }}">Write review</a></article>
        @empty<p class="review-empty">{{ $search !== '' ? 'No pending reviews match “'.$search.'”. Try another name or clear your search.' : 'No completed stays awaiting your review.' }}</p>@endforelse
        {{ $pending->withQueryString()->fragment('pending')->links('reviews.partials.pagination') }}
    </section>
    @endif
</div>
@endsection
