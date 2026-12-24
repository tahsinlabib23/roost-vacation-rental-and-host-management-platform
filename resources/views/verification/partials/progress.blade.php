<section class="verification-progress-card" aria-labelledby="verification-progress-heading">
    <div class="verification-progress-heading">
        <h2 id="verification-progress-heading">{{ $verification['legacyExempt'] ? 'Local testing exemption' : ($verification['fullyVerified'] ? 'Verification complete' : 'Complete your verification') }}</h2>
        <strong>{{ $verification['completed'] }} of 3 checks {{ $verification['legacyExempt'] ? 'satisfied' : 'complete' }}</strong>
    </div>
    <progress class="verification-progress" max="3" value="{{ $verification['completed'] }}" aria-label="Account verification progress">{{ $verification['percentage'] }}%</progress>
    <p>
        @if ($verification['legacyExempt'])
            This existing local account is exempt so you can continue testing. No phone verification or ID approval is implied by this exemption.
        @elseif ($verification['fullyVerified'])
            Your email, phone number, and identity checks are complete. Your role’s features are available.
        @else
            Booking, hosting, and other main features stay locked until your email and phone are verified and your ID is approved.
        @endif
    </p>
</section>
