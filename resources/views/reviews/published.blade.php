@extends('layouts.app')
@section('title', ucfirst($kind).' reviews — '.$targetName)
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/reviews.css') }}">
    <link rel="stylesheet" href="{{ asset('css/published-reviews.css') }}">
    <link rel="stylesheet" href="{{ asset('css/review-reader.css') }}">
@endpush
@section('content')
<div class="dashboard-content published-review-page review-reader">
    <header class="published-review-header"><div class="published-review-heading"><span class="published-target-icon" aria-hidden="true"><svg viewBox="0 0 24 24">@if ($kind !== 'property')<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>@else<path d="m3 10 9-7 9 7v10H3Z"/><path d="M9 20v-7h6v7"/>@endif</svg></span><div><p class="eyebrow">{{ ucfirst($kind) }} reviews</p><h1>{{ $targetName }}</h1><p class="published-review-subtitle">{{ $targetDescription }}</p></div></div><a class="published-review-back" href="{{ $backUrl }}">← {{ $backLabel }}</a></header>
    <section class="published-review-overview" aria-label="Rating summary">
        <div class="published-review-average"><span class="published-summary-label">Overall {{ $kind }} rating</span><strong>{{ $count ? number_format($average, 1) : '—' }} <small>/ 5</small></strong>
            @if ($count) @include('reviews.partials.stars', ['rating' => $average]) @endif
            <p>{{ $count ? $count.' '.str('review')->plural($count).' from '.($kind === 'guest' ? 'hosts' : 'guests') : 'No reviews yet' }}</p>
        </div>
        <div class="published-review-distribution" aria-label="Rating distribution">
            <strong class="published-summary-label">Rating breakdown</strong>
            @foreach ($distribution as $stars => $total)
                <div aria-label="{{ $stars }} stars: {{ $total }} reviews"><span>{{ $stars }} <span aria-hidden="true">★</span></span><progress value="{{ $total }}" max="{{ max(1, $count) }}" aria-label="{{ $stars }} star reviews"></progress><span>{{ $total }}</span></div>
            @endforeach
        </div>
    </section>
    <div class="published-review-list-heading"><h2>{{ $kind === 'guest' ? 'Host feedback' : 'Guest feedback' }}</h2><a class="published-review-back" href="{{ route('reviews.search') }}">Explore reviews →</a><span>{{ $count }} {{ str('review')->plural($count) }}</span></div>
    <div class="published-review-list">
        @forelse ($feedback as $review)
            <article class="published-review-comment"><header><span class="review-avatar" aria-hidden="true">{{ mb_substr($review->reviewer->name, 0, 1) }}</span><div><h3>{{ $review->reviewer->name }}</h3><p>Stayed {{ $review->booking->check_in->format('M j, Y') }} – {{ $review->booking->check_out->format('M j, Y') }}</p>@if ($kind !== 'property')<p>{{ $review->property->title }}</p>@endif</div><div class="published-review-comment-rating">@include('reviews.partials.stars', ['rating' => $review->{$ratingColumn}])<strong>{{ $review->{$ratingColumn} }} / 5</strong></div></header>
            <p class="published-review-comment-text">{{ $review->{$commentColumn} }}</p><footer><span class="published-stay-badge">Completed stay</span><time datetime="{{ $review->created_at->toDateString() }}">Published {{ $review->created_at->format('M j, Y') }}</time></footer></article>
        @empty
            <div class="published-review-empty"><strong>No {{ $kind }} reviews yet</strong><p>Feedback from completed stays will appear here once {{ $kind === 'guest' ? 'hosts' : 'guests' }} publish their reviews.</p></div>
        @endforelse
    </div>
    {{ $feedback->links('reviews.partials.pagination') }}
</div>
@endsection
