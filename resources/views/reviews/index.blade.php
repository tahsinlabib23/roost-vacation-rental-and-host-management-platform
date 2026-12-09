@extends('layouts.app')
@section('title', 'Your reviews')
@push('styles')<link rel="stylesheet" href="{{ asset('css/reviews.css') }}">@endpush
@section('content')
<div class="dashboard-content review-page">
    <header class="page-header"><div><p class="eyebrow">Experiences worth sharing</p><h1>Your reviews</h1><p class="page-intro">Feedback received, feedback shared, and stays ready to review.</p></div></header>
    <section class="review-personal-score" aria-label="Your personal rating">
        <div><p class="eyebrow">{{ $isHostReviewer ? 'Your host rating' : 'Your guest rating' }}</p>
        <strong>{{ $personalCount ? number_format($personalAverage, 1).' / 5' : 'No ratings yet' }}</strong></div>
        <p>{{ $personalCount }} {{ $personalCount === 1 ? 'review' : 'reviews' }} received</p>
    </section>
    @if ($isHostReviewer)
        <section class="review-section" aria-labelledby="place-scores"><h2 id="place-scores">Your places’ ratings</h2>
            <p>Each property has its own rating, separate from your host rating.</p>
            <div class="review-place-grid">
            @forelse ($propertyScores as $place)
                <article class="review-place-score"><h3>{{ $place->title }}</h3><strong>{{ $place->property_review_count ? number_format($place->property_average, 1).' / 5' : 'No ratings yet' }}</strong><p>{{ $place->property_review_count }} property {{ $place->property_review_count === 1 ? 'review' : 'reviews' }}</p></article>
            @empty<p>You have no properties yet.</p>@endforelse
            </div>
            {{ $propertyScores->withQueryString()->fragment('place-scores')->links('reviews.partials.pagination') }}
        </section>
    @endif
    <section class="review-section" aria-labelledby="received"><h2 id="received">Reviews received {{ $isHostReviewer ? 'about you' : 'from hosts' }}</h2>
        @forelse ($received as $review)
            @include('reviews.partials.card', ['mode' => 'received'])
        @empty<p>No reviews received yet. Published feedback will appear here.</p>@endforelse
        {{ $received->withQueryString()->fragment('received')->links('reviews.partials.pagination') }}
    </section>
    @if ($isHostReviewer)
        <section class="review-section" aria-labelledby="property-feedback"><h2 id="property-feedback">Reviews of your places</h2>
            @forelse ($propertyFeedback as $review)
                @include('reviews.partials.card', ['mode' => 'property'])
            @empty<p>Your places have no reviews yet.</p>@endforelse
            {{ $propertyFeedback->withQueryString()->fragment('property-feedback')->links('reviews.partials.pagination') }}
        </section>
    @endif
    <section class="review-section" aria-labelledby="written"><h2 id="written">Reviews written</h2>
        @forelse ($written as $review)
            @include('reviews.partials.card', ['mode' => 'written'])
        @empty<p>You have not written any reviews yet.</p>@endforelse
        {{ $written->withQueryString()->fragment('written')->links('reviews.partials.pagination') }}
    </section>
    <section class="review-section" aria-labelledby="pending"><h2 id="pending">Stays ready to review</h2>
        <p>Review completed stays within one calendar month after checkout. Expired stays do not appear here.</p>
        @forelse ($pending as $booking)
            <article class="review-card review-pending"><div><h3>{{ $booking->property->title }}</h3>
            <p>{{ $isHostReviewer ? 'Guest: '.$booking->guest->name : 'Host: '.$booking->property->host->name }}</p>
            <p>{{ $booking->check_in->format('M j, Y') }} – {{ $booking->check_out->format('M j, Y') }}</p>
            <p class="review-help">Review by {{ $booking->review_deadline->format('M j, Y') }}</p></div>
            <a class="button button-primary" href="{{ route('reviews.create', $booking) }}">Write review</a></article>
        @empty<p>No completed stays awaiting your review.</p>@endforelse
        {{ $pending->withQueryString()->fragment('pending')->links('reviews.partials.pagination') }}
    </section>
</div>
@endsection
