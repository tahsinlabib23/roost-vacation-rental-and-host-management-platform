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
                <p>Use the latest link sent to {{ $pendingEmail }}. Check your spam folder too.</p>
                <p>You can request a new link after 60 seconds. A new link replaces earlier links.</p>
            </div>
        @endif
        <form class="auth-form" method="POST" action="{{ route('register.email.send') }}">
            @csrf
            <div class="field">
                <label for="email">Email address *</label>
                <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email', $pendingEmail) }}" required autofocus placeholder="you@example.com" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email')<p class="field-error" id="email-error">{{ $message }}</p>@enderror
            </div>
            <button class="button button-primary button-wide" type="submit">{{ $pendingEmail ? 'Resend verification link' : 'Send verification link' }}</button>
        </form>
        @if ($localLogMailer)
            <p class="form-privacy">Local development: email delivery is logged, not sent to an inbox.</p>
        @endif
    @endif

    <p class="form-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
@endsection
