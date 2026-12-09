@extends('layouts.app')
@section('title', 'Published review')
@push('styles')<link rel="stylesheet" href="{{ asset('css/reviews.css') }}">@endpush
@section('content')
<div class="dashboard-content review-page">
    <a class="review-back" href="{{ route('reviews.index') }}">← Back to reviews</a>
    <header class="page-header"><div><p class="eyebrow">Published feedback</p><h1>Review of your stay</h1><p class="page-intro">{{ $review->property->title }} · {{ $review->booking->check_in->format('M j, Y') }} – {{ $review->booking->check_out->format('M j, Y') }}</p></div></header>
    @if (session('status'))<p class="review-notice" role="status">{{ session('status') }}</p>@endif
    <p>Written by <strong>{{ $review->reviewer->name }}</strong> · {{ $review->created_at->format('M j, Y') }}</p>
    @if ($review->reviewer_role === 'guest')
        <section class="review-section"><h2>Host: {{ $review->reviewee->name }}</h2><p class="review-score">{{ $review->host_rating }} / 5 <span aria-hidden="true">★</span></p><p class="review-feedback">{{ $review->host_review }}</p></section>
        <section class="review-section"><h2>Place: {{ $review->property->title }}</h2><p class="review-score">{{ $review->property_rating }} / 5 <span aria-hidden="true">★</span></p><p class="review-feedback">{{ $review->property_review }}</p></section>
    @else
        <section class="review-section"><h2>Guest: {{ $review->reviewee->name }}</h2><p class="review-score">{{ $review->guest_rating }} / 5 <span aria-hidden="true">★</span></p><p class="review-feedback">{{ $review->guest_review }}</p></section>
    @endif
</div>
@endsection
