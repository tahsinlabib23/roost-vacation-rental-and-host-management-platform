@php($property = $booking->property)
@php($guide = $property->checkInGuide)
<div class="check-in-grid">
    @can('viewAccessCode', $booking)
        @php($code = $booking->accessCode)
        <section class="booking-card check-in-code-card" aria-labelledby="code-heading">
            <div class="check-in-card-heading">
                <h3 id="code-heading">Access code</h3>
                @if ($code)@include('check-in.partials.state')@endif
            </div>
            @if ($code?->is_usable)
                <div class="check-in-code-row">
                    <strong class="check-in-code" data-code>{{ $code->code }}</strong>
                    <button class="promotion-secondary-button" type="button" data-copy-code hidden>Copy code</button>
                </div>
                <p class="booking-note">Works from <strong>{{ $code->valid_from->format('D, M j, g:i A') }}</strong> until <strong>{{ $code->valid_until->format('D, M j, g:i A') }}</strong>.</p>
            @elseif ($code?->state === 'expired')
                <p class="booking-note">This code stopped working at {{ $code->valid_until->format('g:i A, M j') }}.</p>
            @else
                <p class="booking-note">You have no working code right now. <a href="{{ route('messages.index') }}">Message your host</a> to get one.</p>
            @endif
        </section>
    @endcan

    <section class="booking-card" aria-labelledby="times-heading">
        <h3 id="times-heading">Times</h3>
        <dl class="booking-facts">
            <div><dt>Check-in from</dt><dd>{{ $property->checkInAt($booking->check_in)->format('D, M j, g:i A') }}</dd></div>
            <div><dt>Check-out by</dt><dd>{{ $property->checkOutAt($booking->check_out)->format('D, M j, g:i A') }}</dd></div>
            <div><dt>Address</dt><dd>{{ $property->location }}</dd></div>
        </dl>
    </section>

    @if ($guide?->wifi_name)
        <section class="booking-card" aria-labelledby="wifi-heading">
            <h3 id="wifi-heading">Wi-Fi</h3>
            <dl class="booking-facts">
                <div><dt>Network</dt><dd class="check-in-literal">{{ $guide->wifi_name }}</dd></div>
                <div><dt>Password</dt><dd class="check-in-literal">{{ $guide->wifi_password ?? 'No password needed' }}</dd></div>
            </dl>
        </section>
    @endif

    @foreach ([
        'Getting in' => $guide?->arrival_instructions,
        'House rules' => $guide?->house_rules,
        'Before you leave' => $guide?->departure_instructions,
    ] as $heading => $text)
        @if ($text)
            <section class="booking-card">
                <h3>{{ $heading }}</h3>
                <p class="booking-prose">{{ $text }}</p>
            </section>
        @endif
    @endforeach
</div>
@unless ($guide)
    <p class="booking-note check-in-missing">Your host has not added arrival instructions yet. You can <a href="{{ route('messages.index') }}">send them a message</a>.</p>
@endunless
