@extends('layouts.auth')

@section('title', 'Verify your email')

@section('content')
    <div class="form-heading">
        <p class="eyebrow">Join Roost · Step 1</p>
        <h1>Verify your email.</h1>
        <p>Start with your email. Once verified, you can complete your registration.</p>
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
            <div class="notice" role="status">
                <strong>Check your inbox</strong>
                <p>Enter the latest six-digit code sent to {{ $pendingEmail }}. Check your spam folder too.</p>
                <p>You can request a new code after 60 seconds. A new code replaces earlier codes.</p>
            </div>
        @endif
        @if ($pendingEmail)
            <form class="auth-form" method="POST" action="{{ route('register.email.verify') }}">
                @csrf
                <div class="field">
                    <label for="email-verification-code">Verification code *</label>
                    <input id="email-verification-code" name="email_verification_code" type="text" inputmode="numeric" autocomplete="one-time-code" autofocus pattern="[0-9]{6}" minlength="6" maxlength="6" required placeholder="Enter 6-digit code" @error('email_verification_code') aria-invalid="true" aria-describedby="email-code-error" @enderror>
                    @error('email_verification_code')<p class="field-error" id="email-code-error">{{ $message }}</p>@enderror
                </div>
                <button class="button button-primary button-wide" type="submit">Verify email</button>
            </form>
        @endif
        <form class="auth-form" method="POST" action="{{ route('register.email.send') }}">
            @csrf
            <div class="field">
                <label for="email">Email address *</label>
                <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email', $pendingEmail) }}" required @if (! $pendingEmail) autofocus @endif placeholder="you@example.com" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email')<p class="field-error" id="email-error">{{ $message }}</p>@enderror
            </div>
            <button class="button button-primary button-wide" type="submit">{{ $pendingEmail ? 'Resend code' : 'Send verification code' }}</button>
        </form>
        @if ($localLogMailer)
            <p class="form-privacy">Local development: email delivery is logged, not sent to an inbox.</p>
        @endif
    @endif

    <p class="form-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
@endsection
