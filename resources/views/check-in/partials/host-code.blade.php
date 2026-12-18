@php($code = $booking->accessCodes->sortByDesc('id')->first())
@php($canIssue = $booking->status === 'confirmed' && $booking->property->checkOutAt($booking->check_out)->isFuture())
@if ($code || $canIssue)
    <section class="booking-card" aria-labelledby="access-code-heading">
        <div class="check-in-card-heading">
            <h2 id="access-code-heading">Digital access code</h2>
            @if ($code)@include('check-in.partials.state')@endif
        </div>
        @error('access_code')<p class="booking-note is-problem" role="alert">{{ $message }}</p>@enderror

        @if ($code)
            <strong class="check-in-code">{{ $code->is_usable ? $code->code : $code->masked_code }}</strong>
            <dl class="booking-facts">
                <div><dt>Works from</dt><dd>{{ $code->valid_from->format('M j, Y, g:i A') }}</dd></div>
                <div><dt>Works until</dt><dd>{{ $code->valid_until->format('M j, Y, g:i A') }}</dd></div>
                @if ($code->revoked_at)<div><dt>Revoked</dt><dd>{{ $code->revoked_at->format('M j, Y, g:i A') }}</dd></div>@endif
                <div><dt>Issued</dt><dd>{{ $code->created_at->format('M j, g:i A') }} {{ $code->issuer ? 'by '.$code->issuer->name : 'automatically' }}</dd></div>
            </dl>
        @else
            <p class="booking-note">This reservation has no code yet.</p>
        @endif

        <div class="check-in-actions">
            @if ($canIssue)
                <form method="POST" action="{{ route('host.reservations.access-code.regenerate', $booking) }}" @if ($code?->is_usable) data-confirm="Replace this code? The guest's current code stops working immediately." @endif>
                    @csrf
                    <button class="promotion-secondary-button" type="submit">{{ $code?->is_usable ? 'Regenerate code' : 'Issue new code' }}</button>
                </form>
            @endif
            @if ($code?->is_usable)
                <form method="POST" action="{{ route('host.reservations.access-code.revoke', $booking) }}" data-confirm="Revoke this code? The guest will not be able to get in with it.">
                    @csrf @method('DELETE')
                    <button class="promotion-danger-button" type="submit">Revoke code</button>
                </form>
            @endif
        </div>

        @if ($booking->accessCodes->count() > 1)
            <h3>Earlier codes</h3>
            <ul class="check-in-history">
                @foreach ($booking->accessCodes->sortByDesc('id')->skip(1) as $old)
                    <li>{{ $old->masked_code }} · {{ $old->revoked_at ? 'revoked '.$old->revoked_at->format('M j, g:i A') : 'expired' }}</li>
                @endforeach
            </ul>
        @endif
    </section>
@endif
