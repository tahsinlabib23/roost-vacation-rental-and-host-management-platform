@if (in_array($booking->status, ['confirmed', 'completed'], true))
    <section class="booking-card" aria-labelledby="reminders-heading">
        <h2 id="reminders-heading">Automated stay reminders</h2>
        <dl class="booking-facts reminder-status">
            @foreach ($reminders as $reminder)
                <div>
                    <dt>{{ $reminder['label'] }}</dt>
                    <dd>
                        <span class="status-pill reminder-{{ $reminder['state'] }}">{{ ['sent' => 'Sent', 'upcoming' => 'Upcoming', 'due' => 'Sending soon', 'retrying' => 'Trying again', 'failed' => 'Failed', 'missed' => 'Not sent'][$reminder['state']] }}</span>
                        @if ($reminder['at'])<small>{{ $reminder['at']->format('M j, g:i A') }}</small>@endif
                    </dd>
                </div>
            @endforeach
        </dl>
        <p class="booking-note">Sent to {{ $booking->guest->name }} in Roost and by email.</p>
    </section>
@endif
