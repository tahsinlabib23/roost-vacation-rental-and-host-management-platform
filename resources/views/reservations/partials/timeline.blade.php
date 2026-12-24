<section class="booking-card" aria-labelledby="timeline-heading">
    <h2 id="timeline-heading">Timeline</h2>
    <dl class="booking-facts">
        <div><dt>{{ $booking->confirmed_at && ! $booking->decided_at ? 'Booked instantly' : 'Requested' }}</dt><dd>{{ $booking->created_at->format('M j, Y, g:i A') }}</dd></div>
        @if ($booking->status === 'rejected' && $booking->decided_at)
            <div><dt>Declined</dt><dd>{{ $booking->decided_at->format('M j, Y, g:i A') }}</dd></div>
        @elseif ($booking->request_expired)
            <div><dt>Expired</dt><dd>{{ $booking->expires_at->format('M j, Y, g:i A') }}</dd></div>
        @elseif ($booking->awaits_answer && $booking->expires_at)
            <div><dt>Answer due</dt><dd>{{ $booking->expires_at->format('M j, Y, g:i A') }}</dd></div>
        @elseif ($booking->confirmed_at)
            <div><dt>Confirmed</dt><dd>{{ $booking->confirmed_at->format('M j, Y, g:i A') }}</dd></div>
        @endif
        @if ($booking->cancellation)
            <div><dt>{{ $booking->status_label }}</dt><dd>{{ $booking->cancellation->cancelled_at->format('M j, Y, g:i A') }}</dd></div>
        @endif
        <div><dt>Status now</dt><dd>{{ $booking->status_label }}</dd></div>
    </dl>
</section>
