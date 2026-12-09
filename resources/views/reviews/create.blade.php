@extends('layouts.app')
@section('title', 'Write a review')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/reviews.css') }}">
@endpush
@push('scripts')
    <script src="{{ asset('js/reviews.js') }}" defer></script>
@endpush
@section('content')
<div class="dashboard-content review-page">
    <a href="{{ route('reviews.index') }}" class="review-back">← Back to reviews</a>
    <header class="page-header">
        <div><p class="eyebrow">Your stay, your experience</p><h1>{{ $isGuestReviewer ? 'Write your reviews' : 'Review your guest' }}</h1>
        <p class="page-intro">{{ $isGuestReviewer ? 'Share separate feedback about your host and the place you stayed.' : 'Share your experience hosting this guest.' }}</p></div>
    </header>
    <section class="review-stay" aria-label="Stay details">
        <div><p class="eyebrow">Your stay</p><h2>{{ $booking->property->title }}</h2><p>{{ $booking->property->location }}</p>
        <p>{{ $isGuestReviewer ? 'Host' : 'Guest' }}: <strong>{{ $isGuestReviewer ? $booking->property->host->name : $booking->guest->name }}</strong></p></div>
        <div><strong>{{ $booking->check_in->format('M j, Y') }} – {{ $booking->check_out->format('M j, Y') }}</strong>
        <p>Status: {{ ucfirst($booking->status) }}</p>
        @if ($deadline)<p>Review deadline: {{ $deadline->format('M j, Y, g:i A') }} ({{ config('app.timezone') }})</p>@endif</div>
    </section>
    @if ($unavailableReason)
        <div class="review-notice" role="status"><p>{{ $unavailableReason }}</p>
        @if ($existingReview)<a href="{{ route('reviews.show', $existingReview) }}">View your published review →</a>@endif</div>
    @else
        @if ($errors->any())
            <div class="review-errors" role="alert" tabindex="-1"><strong>Please review the highlighted details.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form action="{{ route('reviews.store', $booking) }}" method="POST" data-review-form>
            @csrf
            @if ($isGuestReviewer)
                @include('reviews.partials.fields', ['target' => 'host', 'heading' => 'Review your host', 'description' => 'How was your experience with '.$booking->property->host->name.'?'])
                @include('reviews.partials.fields', ['target' => 'property', 'heading' => 'Review the place', 'description' => 'How was your stay at '.$booking->property->title.'?'])
            @else
                @include('reviews.partials.fields', ['target' => 'guest', 'heading' => 'Review your guest', 'description' => 'How was your experience hosting '.$booking->guest->name.'?'])
            @endif
            <p class="review-help">Fields marked <span aria-hidden="true">*</span> are required. Your feedback is published immediately after submission.</p>
            <div class="review-actions"><a class="button button-secondary" href="{{ route('reviews.index') }}">Cancel</a><button class="button button-primary" type="submit" data-review-submit>{{ $isGuestReviewer ? 'Submit reviews' : 'Submit review' }}</button></div>
        </form>
    @endif
</div>
@endsection
