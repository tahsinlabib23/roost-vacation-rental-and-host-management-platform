@extends('layouts.app')
@section('title', 'Published review')
@push('styles')<link rel="stylesheet" href="{{ asset('css/reviews.css') }}">@endpush
@push('scripts')<script src="{{ asset('js/reviews.js') }}" defer></script>@endpush
@section('content')
<div class="dashboard-content review-page review-detail-page">
    <header class="page-header review-page-header">
        <div><p class="eyebrow">Reviews &amp; ratings</p><h1>{{ $review->reviewer_role === 'host' ? 'Guest review' : 'Host & property review' }}</h1>
        <p class="page-intro">Feedback from a completed stay at {{ $review->property->title }}.</p></div>
        <a class="review-back" href="{{ route('reviews.index') }}">← Back to reviews</a>
    </header>

    @if (session('status'))
        <div class="review-publication-notice" role="status"><span aria-hidden="true">✓</span>{{ session('status') }}</div>
    @endif

    <section class="review-detail-context" aria-label="Review and stay details">
        <div class="review-detail-stay">
            <span class="review-detail-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10H3Z"/><path d="M9 20v-7h6v7"/></svg></span>
            <div><p class="eyebrow">The stay</p><h2>{{ $review->property->title }}</h2><p>{{ $review->property->location }}</p></div>
            <div class="review-detail-dates"><span>Stay dates</span><strong>{{ $review->booking->check_in->format('M j, Y') }} – {{ $review->booking->check_out->format('M j, Y') }}</strong></div>
        </div>
        <div class="review-detail-author">
            <span class="review-avatar" aria-hidden="true">{{ mb_substr($review->reviewer->name, 0, 1) }}</span>
            <div><span>Written by</span><strong>{{ $review->reviewer->name }}</strong></div>
            <span class="review-author-role">{{ $review->reviewer_role === 'host' ? 'Host' : 'Guest' }}</span>
            <div class="review-detail-published"><span class="review-publication-badge">Published</span><time datetime="{{ $review->created_at->toDateString() }}">{{ $review->created_at->format('M j, Y') }}</time></div>
        </div>
    </section>

    @php
        $feedbackSections = $review->reviewer_role === 'guest'
            ? [['Host experience', 'Host: '.$review->reviewee->name, $review->host_rating, $review->host_review], ['Property experience', 'Place: '.$review->property->title, $review->property_rating, $review->property_review]]
            : [['Hosting experience', 'Guest: '.$review->reviewee->name, $review->guest_rating, $review->guest_review]];
    @endphp
    <div class="review-detail-feedback-grid">
        @foreach ($feedbackSections as [$label, $target, $rating, $feedback])
            <section class="review-detail-feedback" aria-labelledby="feedback-{{ $loop->index }}">
                <header><div><p class="eyebrow">{{ $label }}</p><h2 id="feedback-{{ $loop->index }}">{{ $target }}</h2></div>
                    <span class="review-detail-rating">{{ $rating }} <small>/ 5</small></span>
                </header>
                <div class="review-detail-stars">@include('reviews.partials.stars', ['rating' => $rating])<span>Overall rating</span></div>
                <p class="review-feedback review-detail-comment">{{ $feedback }}</p>
            </section>
        @endforeach
    </div>
    @include('reviews.partials.manage')
    <footer class="review-detail-footer">
        <p>Host, property and guest ratings are recorded separately.</p>
        <a class="button" href="{{ route((int) auth()->id() === (int) $review->reviewer_id ? 'reviews.written' : 'reviews.received') }}">{{ (int) auth()->id() === (int) $review->reviewer_id ? 'View reviews written' : 'View reviews received' }} →</a>
    </footer>
</div>
@endsection
