<section class="booking-card cancellation-card" aria-labelledby="booked-policy-heading">
    <h2 id="booked-policy-heading">Cancellation terms</h2>
    @include('cancellations.partials.policy')
    @if ($allowCancellation && $cancellationQuote)
        <a class="button button-secondary cancellation-start" href="{{ route('bookings.cancellation.show', $booking) }}">{{ $booking->status === 'pending' ? 'Withdraw request' : 'Cancel booking' }}</a>
    @elseif ($allowCancellation && ! $booking->cancellation && $cancellationProblem)
        <p class="booking-note">{{ $cancellationProblem }}</p>
    @endif
</section>
@if ($booking->cancellation)
    @include('cancellations.partials.summary')
@endif
