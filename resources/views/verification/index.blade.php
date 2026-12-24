@extends('layouts.app')

@section('title', 'Your verification')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/verification.css') }}">
@endpush

@section('content')
    <div class="dashboard-content verification-overview">
        <header class="page-header">
            <div>
                <p class="eyebrow">Your account · Verification</p>
                <h1>Your verification.</h1>
                <p class="page-intro">Keep track of your email, phone number, and identity checks.</p>
            </div>
            <a class="button button-secondary" href="{{ route('dashboard') }}">Back to overview</a>
        </header>

        @if (session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif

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
                    Your email, phone number, and identity checks are complete.
                @else
                    Complete phone verification, then submit your government-issued ID for admin review.
                @endif
            </p>
        </section>

        <section class="verification-checks" aria-label="Verification checks">
            @foreach ($verification['checks'] as $index => $check)
                <article class="verification-check" data-verification-check="{{ $check['key'] }}">
                    <span class="verification-check-number" aria-hidden="true">{{ $index + 1 }}</span>
                    <div class="verification-check-copy">
                        <h2>{{ $check['label'] }}</h2>
                        <p>{{ $check['detail'] }}</p>
                        @if ($check['key'] === 'phone')
                            <a class="verification-inline-link" href="{{ route('verification.phone.show') }}">{{ $check['complete'] && ! $verification['legacyExempt'] ? 'Manage phone number' : 'Verify phone number' }}</a>
                        @elseif ($check['key'] === 'identity')
                            <a class="verification-inline-link" href="{{ route('verification.identity.show') }}">View identity verification</a>
                        @endif
                    </div>
                    <span class="verification-status{{ $check['complete'] ? ' verification-status-complete' : '' }}">{{ $check['status'] }}</span>
                </article>
            @endforeach
        </section>

        @if ($verification['rejectionReason'] !== null && $verification['rejectionReason'] !== '')
            <div class="error-summary" role="status"><strong>Your ID needs another look.</strong><p>{{ $verification['rejectionReason'] }}</p></div>
        @endif
    </div>
@endsection
