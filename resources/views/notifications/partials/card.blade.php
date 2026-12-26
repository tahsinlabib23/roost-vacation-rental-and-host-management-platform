@php($data = $notification->data)
@php($type = $data['reminder_type'] ?? null)
@php($canOpen = $booking && auth()->user()->can('viewCheckIn', $booking))
<article class="booking-card notification-card{{ $notification->unread() ? ' is-unread' : '' }}" aria-labelledby="notification-{{ $notification->id }}">
    <div class="notification-heading">
        <span class="status-pill">{{ \App\Models\StayReminder::TYPES[$type] ?? 'Update' }}</span>
        @if ($notification->unread())<span class="status-pill notification-new">New</span>@endif
        <time class="booking-note" datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->format('M j, g:i A') }}</time>
    </div>
    <h2 id="notification-{{ $notification->id }}">{{ $data['property_title'] ?? $data['title'] ?? 'Roost' }}</h2>
    @if (isset($data['check_in']) && isset($data['check_out']))
        <p class="booking-note">{{ \Carbon\CarbonImmutable::parse($data['check_in'])->format('M j') }} – {{ \Carbon\CarbonImmutable::parse($data['check_out'])->format('M j, Y') }}</p>
    @endif

    @if ($canOpen)
        @php($property = $booking->property)
        @php($guide = $property->checkInGuide)
        <dl class="booking-facts">
            @if ($type === 'check_in_reminder')
                <div><dt>Check-in from</dt><dd>{{ $property->checkInAt($booking->check_in)->format('D, M j, g:i A') }}</dd></div>
                <div><dt>Address</dt><dd>{{ $property->location }}</dd></div>
                @can('viewAccessCode', $booking)
                    <div><dt>Access code</dt><dd>{{ $booking->accessCode?->is_usable ? $booking->accessCode->code : 'Not available right now' }}</dd></div>
                @endcan
            @elseif ($type === 'house_guidebook')
                @if ($guide?->wifi_name)
                    <div><dt>Wi-Fi name</dt><dd>{{ $guide->wifi_name }}</dd></div>
                    <div><dt>Wi-Fi password</dt><dd>{{ $guide->wifi_password ?? 'No password needed' }}</dd></div>
                @endif
            @elseif ($type === 'departure_guidelines')
                <div><dt>Check-out by</dt><dd>{{ $property->checkOutAt($booking->check_out)->format('D, M j, g:i A') }}</dd></div>
            @endif
        </dl>
        @foreach (match ($type) {
            'house_guidebook' => ['Getting in' => $guide?->arrival_instructions, 'House rules' => $guide?->house_rules],
            'departure_guidelines' => ['Before you leave' => $guide?->departure_instructions],
            default => [],
        } as $heading => $text)
            @if ($text)
                <h3>{{ $heading }}</h3>
                <p class="booking-prose notification-text">{{ str($text)->limit(220) }}</p>
            @endif
        @endforeach
    @elseif ($booking)
        <p class="booking-note">This stay is {{ $booking->status }}, so its details are no longer shown.</p>
    @endif

    <div class="notification-actions">
        @if ($canOpen)
            <a class="booking-link" href="{{ route('bookings.check-in', $booking) }}">View check-in details <span aria-hidden="true">→</span></a>
        @elseif ($booking)
            <a class="booking-link" href="{{ route('bookings.show', $booking) }}">View booking <span aria-hidden="true">→</span></a>
        @endif
        @if ($notification->unread())
            <form method="POST" action="{{ route('notifications.read', $notification) }}">
                @csrf @method('PATCH')
                <button class="promotion-secondary-button" type="submit" aria-describedby="notification-{{ $notification->id }}">Mark as read</button>
            </form>
        @endif
    </div>
</article>
