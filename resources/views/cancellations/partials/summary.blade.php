<section class="booking-card cancellation-card" aria-labelledby="cancellation-summary-heading">
    <span class="cancellation-badge cancellation-complete">Cancellation recorded</span>
    <h2 id="cancellation-summary-heading">{{ $booking->cancellation->type === \App\Models\Booking::CANCELLATION_WITHDRAWN ? 'Request withdrawn' : 'Booking cancelled' }}</h2>
    <div class="cancellation-history-meta"><p><span>Recorded on</span><strong>{{ $booking->cancellation->cancelled_at->timezone(config('app.timezone'))->format('M j, Y, g:i A') }}</strong><small>{{ config('app.timezone') }}</small></p>
    <p><span>Cancelled by</span><strong>{{ $booking->cancellation->cancelledBy?->name ?? 'Former account' }}</strong></p></div>
    @if ($booking->cancellation->reason)
        <h3>Reason</h3><p class="booking-prose">{{ $booking->cancellation->reason }}</p>
    @endif
    @include('cancellations.partials.amounts', ['amounts' => $booking->cancellation])
</section>
