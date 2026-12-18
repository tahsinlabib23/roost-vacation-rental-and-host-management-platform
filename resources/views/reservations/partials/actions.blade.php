@if ($booking->awaits_answer)
    <section class="booking-card" aria-labelledby="answer-heading">
        <h2 id="answer-heading">Answer this request</h2>
        @if ($booking->expires_at)
            <p class="booking-note">Answer by <strong>{{ $booking->expires_at->format('M j, g:i A') }}</strong> ({{ $booking->expires_at->diffForHumans() }}). After that it is cancelled automatically.</p>
        @endif

        @if ($approvalProblem)
            <p class="booking-note is-problem">{{ $approvalProblem }}</p>
        @else
            <form class="reservation-approve" method="POST" action="{{ route('host.reservations.approve', $booking) }}">
                @csrf @method('PATCH')
                <button class="button button-primary" type="submit">Approve request <span aria-hidden="true">→</span></button>
            </form>
        @endif

        <form class="booking-form reservation-reject" method="POST" action="{{ route('host.reservations.reject', $booking) }}">
            @csrf @method('PATCH')
            <div class="booking-field">
                <label for="decline-reason">Or decline with a reason</label>
                <textarea id="decline-reason" name="decline_reason" rows="3" maxlength="500" required aria-describedby="decline-help" @error('decline_reason') aria-invalid="true" @enderror>{{ old('decline_reason') }}</textarea>
                <p class="booking-note" id="decline-help">The guest will see this.</p>
                @error('decline_reason')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div><button class="promotion-danger-button" type="submit">Decline request</button></div>
        </form>
    </section>
@elseif ($booking->can_be_completed)
    <section class="booking-card" aria-labelledby="complete-heading">
        <h2 id="complete-heading">Has the guest checked out?</h2>
        <p class="booking-note">Mark the stay completed so you and the guest can review each other. Reviews open the day after check-out.</p>
        <form class="reservation-approve" method="POST" action="{{ route('host.reservations.complete', $booking) }}">
            @csrf @method('PATCH')
            <button class="button button-primary" type="submit">Mark completed <span aria-hidden="true">→</span></button>
        </form>
    </section>
@elseif ($booking->status === 'rejected')
    <section class="booking-card" aria-labelledby="reason-heading">
        <h2 id="reason-heading">Why you declined</h2>
        <p class="booking-prose">{{ $booking->decline_reason ?? 'No reason was recorded.' }}</p>
    </section>
@elseif ($booking->request_expired)
    <p class="booking-callout reservation-callout">This request was not answered in time, so it was cancelled.</p>
@endif
