<aside class="booking-card" aria-labelledby="guest-heading">
    <p class="eyebrow">Guest profile</p>
    <h2 id="guest-heading">{{ $booking->guest->name }}</h2>
    <dl class="booking-facts">
        <div><dt>Email</dt><dd class="reservation-email">{{ $booking->guest->email }}</dd></div>
        <div><dt>Member since</dt><dd>{{ $booking->guest->created_at->format('F Y') }}</dd></div>
        <div><dt>Completed stays</dt><dd>{{ $guestProfile['completed_stays'] }}</dd></div>
        <div>
            <dt>Guest rating</dt>
            <dd>
                @if ($guestProfile['average_rating'] !== null)
                    {{ number_format($guestProfile['average_rating'], 1) }} / 5 <span aria-hidden="true">★</span> ({{ $guestProfile['review_count'] }})
                @else
                    Not rated yet
                @endif
            </dd>
        </div>
    </dl>

    <h3>Reviews from hosts</h3>
    @forelse ($guestProfile['reviews'] as $review)
        <article class="reservation-review">
            <p class="booking-prose">{{ $review->guest_review }}</p>
            <p class="booking-note">{{ $review->guest_rating }} / 5 <span aria-hidden="true">★</span> · {{ $review->reviewer->name }}, {{ $review->property->title }} · {{ $review->created_at->format('M Y') }}</p>
        </article>
    @empty
        <p class="booking-note">No host has reviewed this guest yet.</p>
    @endforelse
    @if ($guestProfile['review_count'] > $guestProfile['reviews']->count())
        <p class="booking-note">Showing the {{ $guestProfile['reviews']->count() }} most recent.</p>
    @endif
</aside>
