@extends('layouts.app')

@section('title', 'Verify your phone')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/verification.css') }}">
@endpush

@section('content')
    <div class="dashboard-content verification-overview">
        <header class="page-header">
            <div>
                <p class="eyebrow">Your account · Phone verification</p>
                <h1>Verify your phone.</h1>
                <p class="page-intro">Confirm your Bangladesh mobile number with a code sent by SMS.</p>
            </div>
            <a class="button button-secondary" href="{{ route('verification.index') }}">Back to verification</a>
        </header>

        @if (session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="error-summary" role="alert" tabindex="-1" data-error-summary>
                <strong>Please check your phone verification.</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @if ($phone['currentPhoneVerified'])
            <div class="notice notice-success"><strong>Phone verified: {{ $phone['currentPhone'] }}</strong><p>Your current number stays verified until you confirm a replacement number.</p></div>
        @endif
        @if (! $phone['gatewayAvailable'])
            <div class="notice" role="status"><strong>SMS verification is temporarily unavailable.</strong><p>Please try again later. Your existing verification status has not changed.</p></div>
        @endif

        <div class="phone-verification-grid">
            <section class="phone-verification-card" aria-labelledby="phone-send-heading">
                <h2 id="phone-send-heading">{{ $phone['currentPhoneVerified'] ? 'Verify a replacement number' : 'Your phone number' }}</h2>
                <form class="auth-form" method="POST" action="{{ route('verification.phone.send') }}">
                    @csrf
                    <div class="field">
                        <label for="phone_number">Mobile number *</label>
                        <input id="phone_number" type="tel" name="phone_number" autocomplete="tel" maxlength="30" required placeholder="01712345678 or +8801712345678" value="{{ old('phone_number', $phone['pendingPhone']) }}" @error('phone_number') aria-invalid="true" aria-describedby="phone-number-error" @enderror>
                        @error('phone_number')<p class="field-error" id="phone-number-error">{{ $message }}</p>@enderror
                    </div>
                    <button class="button button-primary button-wide" type="submit" @disabled(! $phone['gatewayAvailable'])>{{ $phone['pendingPhone'] ? 'Request a new code' : 'Send verification code' }}</button>
                </form>
                <p class="phone-verification-help">Wait 60 seconds between requests. Only the latest code works. You can request up to 5 codes per hour.</p>
                @if ($phone['resendAfterSeconds'] > 0)
                    <p class="phone-verification-help" role="status">A new request is available in about {{ $phone['resendAfterSeconds'] }} seconds. Refresh this page to check.</p>
                @endif
            </section>

            <section class="phone-verification-card" aria-labelledby="phone-code-heading">
                <h2 id="phone-code-heading">Enter your SMS code</h2>
                @if ($phone['challengeId'])
                    <p>A code was requested for <strong>{{ $phone['pendingPhone'] }}</strong>.</p>
                    <p>Expires at {{ $phone['expiresAt']->format('g:i A') }}. {{ $phone['attemptsLeft'] }} attempts remaining.</p>
                    <form class="auth-form" method="POST" action="{{ route('verification.phone.confirm') }}">
                        @csrf
                        <input type="hidden" name="challenge_id" value="{{ $phone['challengeId'] }}">
                        <div class="field">
                            <label for="phone_verification_code">6-digit code *</label>
                            <input id="phone_verification_code" type="text" name="phone_verification_code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" required placeholder="Enter the code" @error('phone_verification_code') aria-invalid="true" aria-describedby="phone-code-error" @enderror>
                            @error('phone_verification_code')<p class="field-error" id="phone-code-error">{{ $message }}</p>@enderror
                        </div>
                        <button class="button button-primary button-wide" type="submit">Verify phone number</button>
                    </form>
                @elseif ($phone['pendingPhone'])
                    <p>This code has expired. Request a new code to continue.</p>
                @else
                    <p>Request a code first. Enter the 6 digits here when the SMS arrives.</p>
                @endif
                <p class="phone-verification-help">Never share your code. Verifying your phone does not approve your identity document.</p>
            </section>
        </div>
    </div>
@endsection
