<article class="review-card">
    <header class="review-card-header">
        <span class="review-avatar" aria-hidden="true">{{ mb_substr($mode === 'written' ? $review->reviewee->name : $review->reviewer->name, 0, 1) }}</span>
        <div class="review-card-identity"><h3>{{ $mode === 'written' ? $review->reviewee->name : $review->reviewer->name }}</h3>
        <p>{{ $mode === 'written' ? 'About '.$review->reviewee->name : 'From '.$review->reviewer->name }} · {{ $review->property->title }}</p></div>
        <time class="review-published" datetime="{{ $review->created_at->toDateString() }}">Published {{ $review->created_at->format('M j, Y') }}</time>
    </header>
    <p class="review-stay-dates">Stay: {{ $review->booking->check_in->format('M j, Y') }} – {{ $review->booking->check_out->format('M j, Y') }}</p>
    <div class="review-feedback-grid">
    @if ($review->reviewer_role === 'guest')
        @if ($mode !== 'property')
            <section class="review-feedback-block" aria-label="Host feedback">
                <div class="review-feedback-heading"><strong>Host rating: {{ $review->host_rating }} / 5</strong>@include('reviews.partials.stars', ['rating' => $review->host_rating])</div>
                <p class="review-feedback">{{ $review->host_review }}</p>
            </section>
        @endif
        @if ($mode !== 'received')
            <section class="review-feedback-block" aria-label="Property feedback">
                <div class="review-feedback-heading"><strong>Property rating: {{ $review->property_rating }} / 5</strong>@include('reviews.partials.stars', ['rating' => $review->property_rating])</div>
                <p class="review-feedback">{{ $review->property_review }}</p>
            </section>
        @endif
    @else
        <section class="review-feedback-block" aria-label="Guest feedback">
            <div class="review-feedback-heading"><strong>Guest rating: {{ $review->guest_rating }} / 5</strong>@include('reviews.partials.stars', ['rating' => $review->guest_rating])</div>
            <p class="review-feedback">{{ $review->guest_review }}</p>
        </section>
    @endif
    </div>
    @if ($mode === 'written')
        @include('reviews.partials.manage')
    @endif
</article>
