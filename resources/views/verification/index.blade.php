@extends('layouts.app')

@section('title', 'Your verification')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/verification.css') }}">
    <link rel="stylesheet" href="{{ asset('css/core-pages.css') }}">
    <link rel="stylesheet" href="{{ asset('css/verification-overview.css') }}">
@endpush

@section('content')
    <div class="dashboard-content verification-overview core-page verification-hub">
        <header class="page-header">
            <div>
                <p class="eyebrow">Trust &amp; account access</p>
                <h1>Your verification</h1>
                <p class="page-intro">Three checks. One secure account. Follow your progress below.</p>
            </div>
            <a class="core-secondary" href="{{ route('dashboard') }}">← Back to overview</a>
        </header>

        @if (session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif
        @if (session('verification_required'))
            <div class="notice" role="status"><strong>Verification required</strong><p>{{ session('verification_required') }}</p></div>
        @endif
        @include('verification.partials.progress')
        <section class="verification-access-panel" aria-labelledby="verification-access-heading">
            <span class="verification-hub-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6Z"/><path d="m8 12 3 3 5-6"/></svg></span>
            <div>
                <h2 id="verification-access-heading">{{ $verification['fullyVerified'] ? 'Your account is ready' : 'Your next steps are below' }}</h2>
                <p>{{ $verification['fullyVerified'] ? 'Continue exploring the features available to your account.' : 'Complete each check to unlock your account. If your ID is pending, refresh this page after the admin review.' }}</p>
            </div>
        @if ($verification['fullyVerified'])
            <a class="button button-primary" href="{{ $account->role === 'host' ? route('properties.create') : route('properties.index') }}">{{ $account->role === 'host' ? 'Host a place' : 'Plan a stay' }} →</a>
        @else
            <span class="verification-access-locked">{{ $account->role === 'host' ? 'Hosting locked' : 'Stay planning locked' }}</span>
        @endif
        </section>

        <div class="verification-checks-heading"><div><p class="eyebrow">Your checklist</p><h2>Account checks</h2></div><span>Secure access, step by step</span></div>
        <section class="verification-checks" aria-label="Verification checks">
            @foreach ($verification['checks'] as $index => $check)
                <article class="verification-check{{ $check['complete'] ? ' is-complete' : '' }}" data-verification-check="{{ $check['key'] }}">
                    <span class="verification-check-number" aria-hidden="true">{{ $check['complete'] ? '✓' : '0'.($index + 1) }}</span>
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
        <footer class="verification-hub-help"><div><strong>Need a hand?</strong><p>Find answers about codes, document uploads and account access.</p></div><a class="core-secondary" href="{{ route('help.index') }}">Help &amp; guidance →</a></footer>
    </div>
@endsection
