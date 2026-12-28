@extends('layouts.app')
@section('title', ucfirst($kind).' reviews — '.$targetName)
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/reviews.css') }}">
    <link rel="stylesheet" href="{{ asset('css/published-reviews.css') }}">
@endpush
@section('content')
<div class="dashboard-content published-review-page">
    <a class="published-review-back" href="{{ $backUrl }}">← {{ $backLabel }}</a>
    <header class="published-review-header"><p class="eyebrow">Guest experiences</p><h1>{{ ucfirst($kind) }} reviews</h1><h2>{{ $targetName }}</h2><p>{{ $targetDescription }}</p></header>
    <section class="published-review-overview" aria-label="Rating summary">
        <div class="published-review-average"><strong>{{ $count ? number_format($average, 1) : '—' }} <small>/ 5</small></strong>
            @if ($count) @include('reviews.partials.stars', ['rating' => $average]) @endif
            <p>{{ $count ? $count.' '.str('review')->plural($count).' from guests' : 'No reviews yet' }}</p>
        </div>
        <div class="published-review-distribution" aria-label="Rating distribution">
            @foreach ($distribution as $stars => $total)
                <div aria-label="{{ $stars }} stars: {{ $total }} reviews"><span>{{ $stars }} <span aria-hidden="true">★</span></span><progress value="{{ $total }}" max="{{ max(1, $count) }}" aria-label="{{ $stars }} star reviews"></progress><span>{{ $total }}</span></div>
            @endforeach
        </div>
    </section>
    <div class="published-review-list">
        @forelse ($feedback as $review)
            <article class="published-review-comment"><header><span class="review-avatar" aria-hidden="true">{{ mb_substr($review->reviewer->name, 0, 1) }}</span><div><h3>{{ $review->reviewer->name }}</h3><p>Stayed {{ $review->booking->check_in->format('M j, Y') }} – {{ $review->booking->check_out->format('M j, Y') }}</p>@if ($kind === 'host')<p>{{ $review->property->title }}</p>@endif</div><div class="published-review-comment-rating">@include('reviews.partials.stars', ['rating' => $review->{$ratingColumn}])<strong>{{ $review->{$ratingColumn} }} / 5</strong></div></header>
            <p class="published-review-comment-text">{{ $review->{$commentColumn} }}</p><time datetime="{{ $review->created_at->toDateString() }}">Published {{ $review->created_at->format('M j, Y') }}</time></article>
        @empty
            <div class="published-review-empty"><strong>No {{ $kind }} reviews yet</strong><p>Feedback from completed stays will appear here once guests publish their reviews.</p></div>
        @endforelse
    </div>
    {{ $feedback->links('reviews.partials.pagination') }}
</div>
@endsection
