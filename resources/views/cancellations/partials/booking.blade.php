<section class="booking-card cancellation-card" aria-labelledby="booked-policy-heading">
    <div class="cancellation-booked-heading"><div><p class="eyebrow">Your booked protection</p><h2 id="booked-policy-heading">Cancellation terms</h2></div><span class="cancellation-policy-symbol" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6Z"/><path d="m8 12 3 3 5-6"/></svg></span></div>
    <div class="cancellation-booked-body"><div>
    @include('cancellations.partials.policy')
    </div><div class="cancellation-booked-action">
    @if ($allowCancellation && $cancellationQuote)
        <h3>{{ $booking->status === 'pending' ? 'Plans changed?' : 'Need to cancel?' }}</h3>
        <p class="booking-note">{{ $booking->status === 'pending' ? 'Review your withdrawal before confirming. Your request stays active until you confirm.' : 'See your refund and any retained amount before deciding. Opening the preview does not cancel your stay.' }}</p>
        <a class="button button-secondary cancellation-start" href="{{ route('bookings.cancellation.show', $booking) }}">{{ $booking->status === 'pending' ? 'Withdraw request' : 'Cancel booking' }}</a>
    @elseif ($allowCancellation && ! $booking->cancellation && $cancellationProblem)
        <h3>Cancellation availability</h3>
        <p class="booking-note">{{ $cancellationProblem }}</p>
    @else
        <h3>Saved booking terms</h3><p class="booking-note">These terms were recorded when this stay was booked.</p>
    @endif
    </div></div>
</section>
@if ($booking->cancellation)
    @include('cancellations.partials.summary')
@endif
