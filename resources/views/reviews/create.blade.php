@extends('layouts.app')
@section('title', isset($editingReview) ? 'Edit your review' : 'Write a review')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/reviews.css') }}">
@endpush
@push('scripts')
    <script src="{{ asset('js/reviews.js') }}" defer></script>
@endpush
@section('content')
<div class="dashboard-content review-page review-write-page">
    <header class="page-header review-page-header review-write-header">
        <div class="review-compose-heading"><span class="review-compose-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m16 3 5 5-12 12-6 1 1-6Z"/><path d="m13 6 5 5"/></svg></span>
        <div><p class="eyebrow">{{ isset($editingReview) ? 'Update your feedback' : 'Share your experience' }}</p><h1>{{ isset($editingReview) ? ($isGuestReviewer ? 'Edit your reviews' : 'Edit your guest review') : ($isGuestReviewer ? 'Write your reviews' : 'Review your guest') }}</h1>
        <p class="page-intro">{{ $isGuestReviewer ? 'Tell us about your host and the place you stayed.' : 'Share your feedback about hosting '.$booking->guest->name.'.' }}</p></div></div>
        <a href="{{ route('reviews.index') }}" class="review-back review-write-back"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m10 5-7 7 7 7M3 12h18"/></svg>Back to reviews</a>
    </header>
    <section class="review-detail-context review-write-context" aria-label="Stay details">
        <div class="review-detail-stay">
            <span class="review-detail-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10H3Z"/><path d="M9 20v-7h6v7"/></svg></span>
            <div><p class="eyebrow">Stay details</p><h2>{{ $booking->property->title }}</h2><p>{{ $booking->property->location }}</p></div>
            <div class="review-detail-dates"><span>Stay dates</span><strong>{{ $booking->check_in->format('M j, Y') }} – {{ $booking->check_out->format('M j, Y') }}</strong></div>
        </div>
        <div class="review-write-meta">
            <p>{{ $isGuestReviewer ? 'Host' : 'Guest' }}: <strong>{{ $isGuestReviewer ? $booking->property->host->name : $booking->guest->name }}</strong></p>
            <span class="review-publication-badge">{{ ucfirst($booking->status) }}</span>
            @if ($deadline)<p class="review-write-deadline"><span>Review deadline</span><strong>{{ $deadline->format('M j, Y, g:i A') }}</strong><small>{{ config('app.timezone') }}</small></p>@endif
        </div>
    </section>
    @if ($unavailableReason)
        <div class="review-notice" role="status"><p>{{ $unavailableReason }}</p>
        @if ($existingReview)<a href="{{ route('reviews.show', $existingReview) }}">View your published review →</a>@endif</div>
    @else
        @if ($errors->any())
            <div class="review-errors" role="alert" tabindex="-1"><strong>Please review the highlighted details.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form action="{{ isset($editingReview) ? route('reviews.update', $editingReview) : route('reviews.store', $booking) }}" method="POST" data-review-form>
            @csrf
            @isset($editingReview) @method('PATCH') @endisset
            @if ($isGuestReviewer)
                @include('reviews.partials.fields', ['target' => 'host', 'heading' => 'About '.$booking->property->host->name, 'description' => 'How was your experience with your host?'])
                @include('reviews.partials.fields', ['target' => 'property', 'heading' => 'About '.$booking->property->title, 'description' => 'How was your experience at the property?'])
            @else
                @include('reviews.partials.fields', ['target' => 'guest', 'heading' => 'About '.$booking->guest->name, 'description' => 'How was your experience hosting this guest?'])
            @endif
            <div class="review-write-submit"><p class="review-help">All rating and feedback fields are required.<br>{{ isset($editingReview) ? 'Changes appear immediately. Your original review deadline stays the same.' : 'Your feedback is published immediately after submission.' }}</p>
            <div class="review-actions"><a class="button button-secondary" href="{{ isset($editingReview) ? route('reviews.written') : route('reviews.index') }}">Cancel</a><button class="button button-primary" type="submit" data-review-submit data-submit-label="{{ isset($editingReview) ? 'Save changes' : ($isGuestReviewer ? 'Submit reviews' : 'Submit review') }}">{{ isset($editingReview) ? 'Save changes' : ($isGuestReviewer ? 'Submit reviews' : 'Submit review') }}</button></div></div>
        </form>
    @endif
</div>
@endsection
