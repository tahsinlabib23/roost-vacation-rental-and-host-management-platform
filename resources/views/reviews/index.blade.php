@extends('layouts.app')
@section('title', $section === 'property' ? $property->title.' reviews' : 'Your reviews')
@push('styles')<link rel="stylesheet" href="{{ asset('css/reviews.css') }}">@endpush
@push('scripts')<script src="{{ asset('js/reviews.js') }}" defer></script>@endpush
@section('content')
<div class="dashboard-content review-page">
    @if (session('status'))
        <div class="review-publication-notice" role="status"><span aria-hidden="true">✓</span>{{ session('status') }}</div>
    @endif
    @php
        $pageTitle = match ($section) { 'written' => 'Reviews written', 'pending' => 'Pending reviews', 'received' => 'Reviews received', 'property' => $property->title.' reviews', default => 'Your reviews' };
        $summaryCount = $section === 'property' ? $property->property_review_count : $personalCount;
        $summaryAverage = $section === 'property' ? $property->property_average : $personalAverage;
    @endphp
    <header class="page-header review-page-header">
        <div><p class="eyebrow">Reviews &amp; ratings</p><h1>{{ $pageTitle }}</h1>
        <p class="page-intro">{{ $section === 'property' ? $property->location.' · Guest feedback about this place.' : 'Your reputation, shared experiences and stays ready for feedback.' }}</p></div>
        @if ($section !== 'overview')<a class="review-back" href="{{ route('reviews.index') }}">← Back to Reviews</a>@endif
    </header>
    <nav class="review-navigation" aria-label="Review sections">
        <a href="{{ route('reviews.search') }}">Explore reviews</a>
        @foreach (['overview' => ['reviews.index', 'Review overview'], 'received' => ['reviews.received', 'Reviews received'], 'written' => ['reviews.written', 'Reviews written'], 'pending' => ['reviews.pending', 'Pending reviews']] as $key => [$routeName, $label])
            <a href="{{ route($routeName) }}" @if ($section === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <section class="review-personal-score" aria-label="{{ $section === 'property' ? 'Property average rating' : 'Your personal rating' }}">
        <div class="review-summary-label"><span class="review-summary-symbol" aria-hidden="true">★</span><div>
            <p class="eyebrow">{{ $section === 'property' ? 'Average property rating' : ($isHostReviewer ? 'Your host rating' : 'Your guest rating') }}</p>
            <p>{{ $section === 'property' ? $property->title : 'Feedback from completed stays' }}</p>
        </div></div>
        <div class="review-summary-value"><strong>{{ $summaryCount ? number_format($summaryAverage, 1).' / 5' : 'No ratings yet' }}</strong>
            @if ($summaryCount) @include('reviews.partials.stars', ['rating' => $summaryAverage]) @endif
        </div>
        <div class="review-summary-count"><strong>{{ $summaryCount }}</strong><span>{{ $section === 'property' ? ($summaryCount === 1 ? 'property review' : 'property reviews') : ($summaryCount === 1 ? 'review received' : 'reviews received') }}</span>
            @if ($section === 'property')<small>All published property reviews</small>@endif
        </div>
    </section>
    @if ($section === 'overview')
        <div class="review-overview-grid">
            @foreach ([['reviews.received', 'Reviews received', $received->total(), 'Read the feedback shared about you.'], ['reviews.written', 'Reviews written', $written->total(), 'Revisit the experiences you have shared.'], ['reviews.pending', 'Pending reviews', $pending->total(), 'Completed stays ready for your feedback.']] as [$routeName, $label, $count, $description])
                <a class="review-overview-card" href="{{ route($routeName) }}"><span>{{ $label }}</span><strong>{{ $count }}</strong><p>{{ $description }}</p><span class="review-overview-link">View {{ strtolower($label) }} →</span></a>
            @endforeach
        </div>
    @else
        <form method="GET" class="review-search review-filter-bar" role="search">
            <div class="review-filter-field"><label for="review-filter">{{ $section === 'property' ? 'Search by guest name' : ($section === 'pending' ? 'Search stays' : 'Search reviews') }}</label>
            <input id="review-filter" name="q" type="search" value="{{ $search }}" placeholder="{{ $section === 'property' ? 'Enter a guest’s name' : 'Search by property or person' }}" @if ($section === 'property') aria-describedby="review-filter-help" @endif>
            @if ($section === 'property')<p id="review-filter-help" class="review-help">Find feedback from a guest who reviewed this property.</p>@endif</div>
            <div class="review-filter-buttons"><button class="button button-primary" type="submit">Search</button><a class="button" href="{{ url()->current() }}">Clear</a></div>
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
        <section class="review-section" aria-labelledby="property-feedback"><div class="review-section-heading"><div><p class="eyebrow">Guest experiences</p><h2 id="property-feedback">{{ $property->title }} — Reviews</h2></div><span class="review-result-count">{{ $propertyFeedback->total() }} {{ $propertyFeedback->total() === 1 ? 'review' : 'reviews' }}{{ $search !== '' ? ' found' : '' }}</span></div>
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
