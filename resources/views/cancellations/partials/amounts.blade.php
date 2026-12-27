<dl class="cancellation-amounts">
    <div><dt>Booking total after discounts</dt><dd>৳{{ number_format((float) $amounts['original_amount'], 2) }}</dd></div>
    <div><dt>Refund percentage</dt><dd>{{ $amounts['refund_percentage'] }}%</dd></div>
    <div class="cancellation-refund"><dt>Calculated refund <small>Based on your booked terms</small></dt><dd>৳{{ number_format((float) $amounts['refund_amount'], 2) }}</dd></div>
    <div><dt>Amount retained</dt><dd>৳{{ number_format((float) $amounts['retained_amount'], 2) }}</dd></div>
</dl>
<p class="booking-note cancellation-payment-note">This is your calculated refund entitlement. Cancelling records this amount; money transfers are handled through the payment workflow.</p>
