<section class="booking-card cancellation-card cancellation-record" aria-labelledby="cancellation-summary-heading">
    <header class="cancellation-record-header"><div class="cancellation-title-group"><span class="cancellation-record-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg></span><div><p class="eyebrow">Cancellation history</p>
    <h2 id="cancellation-summary-heading">{{ $booking->cancellation->type === \App\Models\Booking::CANCELLATION_WITHDRAWN ? 'Request withdrawn' : 'Booking cancelled' }}</h2></div></div><span class="cancellation-badge cancellation-complete">Cancellation recorded</span></header>
    <div class="cancellation-record-body"><div>
    <dl class="cancellation-record-meta"><div><dt>Recorded on</dt><dd><time datetime="{{ $booking->cancellation->cancelled_at->toIso8601String() }}">{{ $booking->cancellation->cancelled_at->timezone(config('app.timezone'))->format('M j, Y, g:i A') }}</time><small>{{ config('app.timezone') }}</small></dd></div>
    <div><dt>Cancelled by</dt><dd>{{ $booking->cancellation->cancelledBy?->name ?? 'Former account' }}</dd></div></dl>
    @if ($booking->cancellation->reason)
        <div class="cancellation-record-reason"><h3>Reason for cancellation</h3><p class="booking-prose">{{ $booking->cancellation->reason }}</p></div>
    @endif
    </div><div class="cancellation-record-financials"><div class="cancellation-record-refund"><span>Calculated refund</span><strong>৳{{ number_format((float) $booking->cancellation->refund_amount, 2) }}</strong><small>{{ $booking->cancellation->refund_percentage }}% of the booking total · Based on booked terms</small></div>
    <dl class="cancellation-record-breakdown"><div><dt>Booking total after discounts</dt><dd>৳{{ number_format((float) $booking->cancellation->original_amount, 2) }}</dd></div><div><dt>Refund percentage</dt><dd>{{ $booking->cancellation->refund_percentage }}%</dd></div><div><dt>Amount retained</dt><dd>৳{{ number_format((float) $booking->cancellation->retained_amount, 2) }}</dd></div></dl></div></div>
    <footer class="cancellation-record-footer"><span aria-hidden="true">ⓘ</span><p>This record confirms your cancellation and calculated refund entitlement. Money transfers are handled through the payment workflow.</p></footer>
</section>
