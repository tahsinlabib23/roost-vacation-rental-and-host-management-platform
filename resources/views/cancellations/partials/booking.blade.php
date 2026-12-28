<section class="booking-card cancellation-card cancellation-booked-card" aria-labelledby="booked-policy-heading">
    <div class="cancellation-booked-heading"><div class="cancellation-title-group"><span class="cancellation-policy-symbol" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6Z"/><path d="m8 12 3 3 5-6"/></svg></span><div><p class="eyebrow">Your reservation</p><h2 id="booked-policy-heading">Cancellation policy</h2></div></div><span class="cancellation-badge">{{ $policyDetails['label'] }}</span></div>
    <div class="cancellation-booked-body"><div>
    @include('cancellations.partials.policy', ['showBadge' => false])
    </div><div class="cancellation-booked-action">
    @if ($allowCancellation && $cancellationQuote)
        <p class="cancellation-estimate-label">{{ $booking->status === 'pending' ? 'Withdrawal estimate' : 'Refund if cancelled now' }}</p>
        <strong class="cancellation-estimate-value">৳{{ number_format((float) $cancellationQuote['refund_amount'], 2) }}</strong>
        <p class="cancellation-estimate-percent">{{ $cancellationQuote['refund_percentage'] }}% of your booking total</p>
        <dl class="cancellation-estimate-retained"><dt>Amount retained</dt><dd>৳{{ number_format((float) $cancellationQuote['retained_amount'], 2) }}</dd></dl>
        <a class="button cancellation-start" href="{{ route('bookings.cancellation.show', $booking) }}">{{ $booking->status === 'pending' ? 'Review withdrawal' : 'Review cancellation' }} <span aria-hidden="true">→</span></a>
        <p class="booking-note cancellation-preview-help">Nothing changes until you confirm.<br>Amounts are checked again in the preview.</p>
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
