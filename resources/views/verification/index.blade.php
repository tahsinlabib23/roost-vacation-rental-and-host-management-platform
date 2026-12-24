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
        @if (session('verification_required'))
            <div class="notice" role="status"><strong>Verification required</strong><p>{{ session('verification_required') }}</p></div>
        @endif
        @include('verification.partials.progress')
        @if ($verification['fullyVerified'])
            <div class="verification-feature-access"><a class="button button-primary" href="{{ $account->role === 'host' ? route('properties.create') : route('properties.index') }}">{{ $account->role === 'host' ? 'Host a place' : 'Plan a stay' }}</a></div>
        @else
            <div class="verification-feature-access"><button class="button button-secondary" type="button" disabled>{{ $account->role === 'host' ? 'Hosting locked' : 'Stay planning locked' }}</button><p>Your main features unlock automatically after approval. Refresh this page to see an updated decision.</p></div>
        @endif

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
