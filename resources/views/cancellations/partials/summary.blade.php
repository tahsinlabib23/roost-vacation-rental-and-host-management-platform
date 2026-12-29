<section class="booking-card cancellation-card cancellation-record" aria-labelledby="cancellation-summary-heading">
    <header class="cancellation-record-header"><div class="cancellation-title-group"><span class="cancellation-record-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg></span><div><p class="eyebrow">Cancellation history</p>
    <h2 id="cancellation-summary-heading">{{ $booking->cancellation->type === \App\Models\Booking::CANCELLATION_WITHDRAWN ? 'Request withdrawn' : 'Booking cancelled' }}</h2></div></div><span class="cancellation-badge cancellation-complete">Cancellation recorded</span></header>
    <div class="cancellation-record-body"><div>
    <dl class="cancellation-record-meta"><div><dt>Recorded on</dt><dd><time datetime="{{ $booking->cancellation->cancelled_at->toIso8601String() }}">{{ $booking->cancellation->cancelled_at->timezone(config('app.timezone'))->format('M j, Y, g:i A') }}</time><small>{{ config('app.timezone') }}</small></dd></div>
    <div><dt>Cancelled by</dt><dd>{{ $booking->cancellation->cancelledBy?->name ?? 'Former account' }}</dd></div></dl>
    <div class="cancellation-record-policy"><span>Booked cancellation policy</span><strong>{{ $booking->cancellation->policy_snapshot['label'] ?? 'Terms unavailable' }}{{ isset($booking->cancellation->policy_snapshot['label']) ? ' policy' : '' }}</strong><p>These terms were saved with this booking.</p></div>
    @if ($booking->cancellation->reason)
        <div class="cancellation-record-reason"><h3>Reason for cancellation</h3><p class="booking-prose">{{ $booking->cancellation->reason }}</p></div>
    @endif
    </div><div class="cancellation-record-financials"><div class="cancellation-record-refund"><span>Calculated refund</span><strong>৳{{ number_format((float) $booking->cancellation->refund_amount, 2) }}</strong><small>{{ $booking->cancellation->refund_percentage }}% of the booking total · Based on booked terms</small></div>
    <dl class="cancellation-record-breakdown"><div><dt>Booking total after discounts</dt><dd>৳{{ number_format((float) $booking->cancellation->original_amount, 2) }}</dd></div><div><dt>Refund percentage</dt><dd>{{ $booking->cancellation->refund_percentage }}%</dd></div><div><dt>Amount retained</dt><dd>৳{{ number_format((float) $booking->cancellation->retained_amount, 2) }}</dd></div></dl></div></div>
    <footer class="cancellation-record-footer"><span class="cancellation-record-footer-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg></span><div><h3>Cancellation saved</h3><p>The refund shown above is your calculated entitlement. Any money transfer is handled separately through the payment workflow.</p></div></footer>
</section>
