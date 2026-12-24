@if (in_array($booking->status, ['confirmed', 'completed'], true) || ($booking->status === 'cancelled' && $booking->cancellation))
    <section class="booking-card" aria-labelledby="reminders-heading">
        <h2 id="reminders-heading">Automated stay reminders</h2>
        <dl class="booking-facts reminder-status">
            @foreach ($reminders as $reminder)
                <div>
                    <dt>{{ $reminder['label'] }}</dt>
                    <dd>
                        <span class="status-pill reminder-{{ $reminder['state'] }}">{{ ['sent' => 'Sent', 'upcoming' => 'Upcoming', 'due' => 'Sending soon', 'retrying' => 'Trying again', 'failed' => 'Failed', 'missed' => 'Not sent', 'cancelled' => 'Stopped'][$reminder['state']] }}</span>
                        @if ($reminder['at'])<small>{{ $reminder['at']->format('M j, g:i A') }}</small>@endif
                    </dd>
                </div>
            @endforeach
        </dl>
        <p class="booking-note">{{ $booking->status === 'cancelled' ? 'Future reminders have stopped. Earlier delivery records are retained.' : 'Sent to '.$booking->guest->name.' in Roost and by email.' }}</p>
    </section>
@endif
