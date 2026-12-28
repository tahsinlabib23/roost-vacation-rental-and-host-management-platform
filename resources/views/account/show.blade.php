@extends('layouts.app')

@section('title', 'Account details')

@push('styles')<link rel="stylesheet" href="{{ asset('css/verification.css') }}">@endpush
@push('styles')<link rel="stylesheet" href="{{ asset('css/core-pages.css') }}">@endpush

@section('content')
    <div class="dashboard-content verification-overview core-page account-home">
        <header class="page-header"><div><p class="eyebrow">Your Roost profile</p><h1>Account details</h1><p class="page-intro">Your personal information and verification status, in one place.</p></div><a class="core-secondary" href="{{ route('help.index') }}">Get help →</a></header>
        <section class="core-profile"><span class="core-profile-avatar" aria-hidden="true">{{ mb_substr($account->name, 0, 1) }}</span><div><p class="eyebrow">{{ ucfirst($account->role) }} account</p><h2>{{ $account->name }}</h2><p>{{ $account->email }}</p></div><span class="core-badge">{{ $account->role === 'admin' ? 'Administrator' : ($account->hasLegacyVerificationExemption() ? 'Local test access' : ($account->isFullyVerified() ? 'Verified account' : 'Verification incomplete')) }}</span></section>
        <div class="core-account-grid"><section class="identity-panel"><p class="eyebrow">Profile information</p><h2>Personal details</h2><dl class="core-account-details">
                <div><dt>Full name</dt><dd>{{ $account->name }}</dd></div><div><dt>Account role</dt><dd>{{ ucfirst($account->role) }}</dd></div>
                <div><dt>Email address</dt><dd>{{ $account->email }}<span class="core-field-status">{{ $account->email_verified_at ? 'Verified' : 'Not verified' }}</span></dd></div>
                <div><dt>Phone number</dt><dd>{{ $account->phone_number ?: 'Not provided' }}<span class="core-field-status">{{ $account->phone_number && $account->phone_verified_at ? 'Verified' : 'Not verified' }}</span></dd></div>
            </dl></section>
        <section class="identity-panel core-account-security"><span class="core-section-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6Z"/><path d="m8 12 3 3 5-6"/></svg></span><p class="eyebrow">Account access</p><h2>Verification &amp; security</h2>
            @if ($account->role === 'admin')
                <p>This is an administrator account. Identity requests are available in your admin workspace.</p>
            @elseif ($account->hasLegacyVerificationExemption())
                <p>This existing local account has a testing exemption. The individual checks above show their actual status.</p>
            @endif
            @if ($account->role !== 'admin')<p>Track your email, phone and identity checks. Your account details stay available while verification is in progress.</p><a class="button button-primary" href="{{ route('verification.index') }}">View verification →</a>@else<a class="button button-primary" href="{{ route('admin.identity.index') }}">Identity requests →</a>@endif
        </section></div>
    </div>
@endsection
