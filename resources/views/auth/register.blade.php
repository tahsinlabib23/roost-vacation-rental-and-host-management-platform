@extends('layouts.auth')

@section('title', 'Create your account')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/verification.css') }}">
    <link rel="stylesheet" href="{{ asset('css/registration-portal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/registration-details.css') }}">
@endpush

@section('content')
<div class="registration-portal registration-details-page">
    <ol class="registration-steps" aria-label="Registration progress"><li class="registration-step-complete"><span aria-label="Completed">✓</span> Email verified</li><li aria-current="step"><span>02</span> Account details</li></ol>
    <span class="registration-mail-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg></span>
    <div class="form-heading">
        <p class="eyebrow">One more step to join</p>
        <h1>Create your account.</h1>
        <p>Your email is verified. Tell us a little about yourself and choose how you’ll use Roost.</p>
    </div>

    @if (session('status'))
        <div class="notice notice-success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="error-summary" role="alert" tabindex="-1" data-error-summary>
            <strong>There’s a little more to fill in.</strong>
            <p>Review the highlighted fields and try again.</p>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form class="auth-form register-form" method="POST" action="{{ route('register.store') }}">
        @csrf

        <div class="field registration-email-proof" role="group" aria-label="Verified email address">
            <div class="registration-proof-heading"><span>Email address</span><span class="registration-proof-badge">✓ Verified</span></div>
            <p><strong>{{ $verifiedEmail }}</strong></p>
            <small>This verified email stays fixed during registration.</small>
            @error('email')<p class="field-error" id="email-error">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="name">Your name *</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required autofocus placeholder="Name you go by" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            @error('name')<p class="field-error" id="name-error">{{ $message }}</p>@enderror
        </div>

        <fieldset class="role-picker" @error('role') aria-describedby="role-error" @enderror>
            <legend>I’m here to… *</legend>
            <label class="role-option" for="role-host">
                <input id="role-host" type="radio" name="role" value="host" @checked(old('role', 'host') === 'host')>
                <span class="role-radio" aria-hidden="true"></span>
                <span class="registration-role-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10H3Z"/><path d="M9 20v-7h6v7"/></svg></span>
                <span><strong>Host a place</strong><small>Manage your rentals and guest stays</small></span>
            </label>
            <label class="role-option" for="role-guest">
                <input id="role-guest" type="radio" name="role" value="guest" @checked(old('role') === 'guest')>
                <span class="role-radio" aria-hidden="true"></span>
                <span class="registration-role-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="14" rx="3"/><path d="M8 7V3h8v4M8 10v8m8-8v8"/></svg></span>
                <span><strong>Plan a stay</strong><small>Keep your trips and bookings together</small></span>
            </label>
            @error('role')<p class="field-error" id="role-error">{{ $message }}</p>@enderror
        </fieldset>

        <div class="field">
            <label for="password">Create a password *</label>
            <div class="password-field">
                <input id="password" name="password" type="password" autocomplete="new-password" required placeholder="At least 8 characters" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                <button class="password-toggle" type="button" data-password-toggle="password" aria-label="Show password">Show</button>
            </div>
            @error('password')<p class="field-error" id="password-error">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="password_confirmation">Confirm password *</label>
            <div class="password-field"><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required placeholder="Enter it once more"><button class="password-toggle" type="button" data-password-toggle="password_confirmation" aria-label="Show password confirmation">Show</button></div>
        </div>

        <button class="button button-primary button-wide" type="submit"><span>Create your account</span><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4 10h11M10 5l5 5-5 5"/></svg></button>
    </form>
    <p class="registration-next-note"><strong>What comes next?</strong>Verify your phone and submit your ID for admin approval to unlock booking and hosting features.</p>

    <p class="form-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
    <p class="form-privacy">By joining, you agree to use Roost respectfully and keep your account details secure.</p>
</div>
@endsection
