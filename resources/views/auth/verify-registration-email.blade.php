@extends('layouts.auth')

@section('title', 'Verify your email')
@push('styles')<link rel="stylesheet" href="{{ asset('css/registration-portal.css') }}">@endpush

@section('content')
<div class="registration-portal">
    <ol class="registration-steps" aria-label="Registration progress"><li aria-current="step"><span>01</span> Verify email</li><li><span>02</span> Account details</li></ol>
    <span class="registration-mail-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m3 7 9 6 9-6"/></svg></span>
    <div class="form-heading">
        <p class="eyebrow">A thoughtful start</p>
        <h1>{{ $verifiedEmail ? 'Email verified.' : ($pendingEmail ? 'Check your inbox.' : 'Welcome to Roost.') }}</h1>
        <p>{{ $verifiedEmail ? 'You’re ready to complete your account details.' : ($pendingEmail ? 'Enter your verification code to continue your registration.' : 'First, let’s verify your email. Your account details come next.') }}</p>
    </div>

    @if (session('status'))
        <div class="notice notice-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="error-summary" role="alert" tabindex="-1" data-error-summary>
            <strong>Please review your email request.</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @if ($verifiedEmail)
        <div class="notice notice-success"><strong>Email verified</strong><p>{{ $verifiedEmail }}</p></div>
        <a class="button button-primary button-wide" href="{{ route('register.details') }}">Continue registration</a>
    @else
        @if ($pendingEmail)
            <div class="notice registration-delivery" role="status">
                <span>Code sent to</span><strong>{{ $pendingEmail }}</strong>
                <p>Your six-digit code expires in 5 minutes. Check your spam folder if it hasn’t arrived.</p>
            </div>
        @endif
        @if ($pendingEmail)
            <form class="auth-form registration-code-form" method="POST" action="{{ route('register.email.verify') }}">
                @csrf
                <div class="field">
                    <label for="email-verification-code">Verification code *</label>
                    <input id="email-verification-code" name="email_verification_code" type="text" inputmode="numeric" autocomplete="one-time-code" autofocus pattern="[0-9]{6}" minlength="6" maxlength="6" required placeholder="000000" @error('email_verification_code') aria-invalid="true" aria-describedby="email-code-error" @enderror>
                    @error('email_verification_code')<p class="field-error" id="email-code-error">{{ $message }}</p>@enderror
                </div>
                <button class="button button-primary button-wide" type="submit">Verify email</button>
            </form>
        @endif
        <form class="auth-form registration-email-form {{ $pendingEmail ? 'registration-resend-form' : '' }}" method="POST" action="{{ route('register.email.send') }}">
            @csrf
            <div class="field">
                <label for="email">Email address *</label>
                <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email', $pendingEmail) }}" required @if (! $pendingEmail) autofocus @endif placeholder="you@example.com" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email')<p class="field-error" id="email-error">{{ $message }}</p>@enderror
                @if (! $pendingEmail)<p class="registration-field-help">Use an email you can access. We’ll send a six-digit verification code.</p>@endif
            </div>
            <button class="button {{ $pendingEmail ? 'registration-resend-button' : 'button-primary' }} button-wide" type="submit">{{ $pendingEmail ? 'Send a new code' : 'Send verification code' }} <span aria-hidden="true">→</span></button>
            @if ($pendingEmail)<p class="registration-field-help">Wait 60 seconds before resending. A new code replaces earlier codes. You can update the email above if needed.</p>@endif
        </form>
        @if ($localLogMailer)
            <p class="form-privacy">Local development: email delivery is logged, not sent to an inbox.</p>
        @endif
    @endif
    <p class="registration-reassurance"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6Z"/><path d="m8 12 3 3 5-6"/></svg><span>Your email is verified before an account is created.</span></p>
    <p class="form-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
</div>
@endsection
