<section class="booking-card cancellation-card" aria-labelledby="cancellation-summary-heading">
    <h2 id="cancellation-summary-heading">{{ $booking->cancellation->type === \App\Models\Booking::CANCELLATION_WITHDRAWN ? 'Request withdrawn' : 'Booking cancelled' }}</h2>
    <p>{{ $booking->cancellation->cancelled_at->timezone(config('app.timezone'))->format('M j, Y, g:i A') }} ({{ config('app.timezone') }})</p>
    <p>Cancelled by {{ $booking->cancellation->cancelledBy?->name ?? 'Former account' }}</p>
    @if ($booking->cancellation->reason)
        <h3>Reason</h3><p class="booking-prose">{{ $booking->cancellation->reason }}</p>
    @endif
    @include('cancellations.partials.amounts', ['amounts' => $booking->cancellation])
</section>
