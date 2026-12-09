<article class="review-card">
    <h3>{{ $review->property->title }}</h3>
    <p>{{ $mode === 'written' ? 'About '.$review->reviewee->name : 'From '.$review->reviewer->name }} · {{ $review->booking->check_in->format('M j, Y') }} – {{ $review->booking->check_out->format('M j, Y') }}</p>
    @if ($review->reviewer_role === 'guest')
        @if ($mode !== 'property')
            <p class="review-score">Host rating: {{ $review->host_rating }} / 5 <span aria-hidden="true">★</span></p>
            <p class="review-feedback">{{ $review->host_review }}</p>
        @endif
        @if ($mode !== 'received')
            <p class="review-score">Property rating: {{ $review->property_rating }} / 5 <span aria-hidden="true">★</span></p>
            <p class="review-feedback">{{ $review->property_review }}</p>
        @endif
    @else
        <p class="review-score">Guest rating: {{ $review->guest_rating }} / 5 <span aria-hidden="true">★</span></p>
        <p class="review-feedback">{{ $review->guest_review }}</p>
    @endif
    <p class="review-help">Published {{ $review->created_at->format('M j, Y') }}</p>
</article>
