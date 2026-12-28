@extends('layouts.auth')

@section('title', 'Verification link')

@section('content')
    <div class="form-heading">
        <p class="eyebrow">Join Roost · Email verification</p>
        <h1>Let’s try again.</h1>
    </div>
    <div class="error-summary" role="alert">
        @if ($result === 'expired')
            <strong>This verification link has expired.</strong>
            <p>Request a fresh link to continue.</p>
        @elseif ($result === 'used')
            <strong>This link has already been used or replaced.</strong>
            <p>If you already verified in this browser, continue registration below. Otherwise, request a fresh link.</p>
        @elseif ($result === 'registered')
            <strong>This email already has an account.</strong>
            <p>Sign in to your existing account.</p>
        @else
            <strong>This verification link is invalid.</strong>
            <p>Open the complete link from your email, or request a fresh link.</p>
        @endif
    </div>
    <a class="button button-primary button-wide" href="{{ route('register') }}">Back to registration</a>
    <p class="form-switch">Already registered? <a href="{{ route('login') }}">Sign in</a></p>
@endsection
