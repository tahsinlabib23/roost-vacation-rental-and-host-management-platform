<section class="booking-card cancellation-card cancellation-confirm-card" aria-labelledby="cancellation-confirm-heading">
    <div class="cancellation-confirm-heading"><span class="cancellation-step">02</span><div><p class="eyebrow">Your decision</p><h2 id="cancellation-confirm-heading">Review and confirm</h2><p class="booking-note">Your booking stays unchanged until you confirm below.</p></div></div>
                    <form method="POST" action="{{ route('bookings.cancellation.store', $booking) }}" class="cancellation-form" data-cancellation-form>
                        @csrf
                        <input type="hidden" name="quote_reference" value="{{ $quoteReference }}">
                        <div class="booking-field">
                            <label for="cancellation-reason">Reason for {{ $booking->status === 'pending' ? 'withdrawal' : 'cancellation' }} <span>(optional)</span></label>
                            <textarea id="cancellation-reason" name="reason" maxlength="500" rows="3" aria-describedby="cancellation-reason-count" placeholder="Tell us what changed…" @error('reason') aria-invalid="true" @enderror>{{ old('reason') }}</textarea>
                            <p class="cancellation-counter" id="cancellation-reason-count"><span data-cancellation-count>{{ mb_strlen((string) old('reason', '')) }}</span> / 500 characters</p>
                        </div>
                        <div class="cancellation-confirm-field"><p class="cancellation-confirm-label">Confirmation <span>(required)</span></p>
                        <label class="cancellation-confirm">
                            <input type="checkbox" name="confirm_cancellation" value="1" required>
                            <span><strong>Confirm my decision</strong>I have reviewed the amounts above and confirm {{ $booking->status === 'pending' ? 'withdrawal of this request' : 'cancellation of this booking' }}. *</span>
                        </label></div>
                        <div class="cancellation-confirm-footer"><p class="booking-note">Amounts are checked again when you confirm. If they change, you will be asked to review them again.</p>
                        <div class="cancellation-actions">
                            <a class="button button-secondary" href="{{ route('bookings.show', $booking) }}">Keep my {{ $booking->status === 'pending' ? 'request' : 'booking' }}</a>
                            <button type="submit" class="button cancellation-danger" data-cancellation-submit>{{ $booking->status === 'pending' ? 'Confirm withdrawal' : 'Confirm cancellation' }}</button>
                        </div></div>
                    </form>
</section>
