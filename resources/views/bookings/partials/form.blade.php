<h2 id="booking-heading">{{ $property->instant_book ? 'Book your stay' : 'Request your stay' }}</h2>
<p class="booking-note">
    {{ $property->instant_book
        ? 'Your stay is confirmed as soon as you book.'
        : 'The host has '.config('booking.request_expiry_hours').' hours to answer, or until check-in if that is sooner.' }}
</p>

@if ($errors->any())
    <div class="booking-errors" data-error-summary tabindex="-1" role="alert">
        <strong>Please check your booking.</strong>
        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<form class="booking-form" method="POST" action="{{ route('properties.bookings.store', $property) }}"
      data-booking-form data-quote-url="{{ route('bookings.quote', $property) }}">
    @csrf
    <div class="booking-field-pair">
        <div class="booking-field">
            <label for="booking-check-in">Check-in</label>
            <input id="booking-check-in" name="check_in" type="date" min="{{ today()->format('Y-m-d') }}" value="{{ old('check_in') }}" required @error('check_in') aria-invalid="true" @enderror>
        </div>
        <div class="booking-field">
            <label for="booking-check-out">Check-out</label>
            <input id="booking-check-out" name="check_out" type="date" min="{{ today()->addDay()->format('Y-m-d') }}" value="{{ old('check_out') }}" required @error('check_out') aria-invalid="true" @enderror>
        </div>
    </div>
    <div class="booking-field">
        <label for="booking-guests">Guests</label>
        <input id="booking-guests" name="guest_count" type="number" min="1" max="{{ $property->guest_capacity }}" value="{{ old('guest_count', 1) }}" required @error('guest_count') aria-invalid="true" @enderror>
    </div>
    <div class="booking-field">
        <label for="booking-coupon">Coupon code <span>(optional)</span></label>
        <input id="booking-coupon" name="coupon_code" type="text" maxlength="64" autocomplete="off" autocapitalize="characters" value="{{ old('coupon_code') }}" @error('coupon_code') aria-invalid="true" @enderror>
    </div>
    <div class="booking-field">
        <label for="booking-message">Message to host <span>(optional)</span></label>
        <textarea id="booking-message" name="guest_message" rows="3" maxlength="1000" @error('guest_message') aria-invalid="true" @enderror>{{ old('guest_message') }}</textarea>
    </div>

    <div class="booking-quote" aria-live="polite">
        <p class="booking-quote-heading">Your price estimate</p>
        <div class="booking-quote-empty" data-quote-empty><span class="booking-quote-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7 3v4m10-4v4M3 10h18M5 5h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z"/><path d="m9 15 2 2 4-4"/></svg></span><div><p class="booking-note" data-quote-message>Choose your dates to see the price.</p><p class="booking-quote-help" data-quote-help>We’ll calculate your stay total and eligible savings automatically.</p></div></div>
        <dl class="booking-price" data-quote-price hidden>
            <div><dt data-quote-nights></dt><dd data-quote-subtotal></dd></div>
            <div data-quote-discount-row hidden><dt data-quote-discount-label></dt><dd class="booking-saving" data-quote-discount></dd></div>
            <div class="booking-price-total"><dt>Total</dt><dd data-quote-total></dd></div>
        </dl>
    </div>

    <button class="button button-primary button-wide" type="submit" data-booking-submit>
        {{ $property->instant_book ? 'Book now' : 'Send request' }} <span aria-hidden="true">→</span>
    </button>
</form>
