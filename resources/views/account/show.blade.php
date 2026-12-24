@extends('layouts.app')

@section('title', 'Account details')

@push('styles')<link rel="stylesheet" href="{{ asset('css/verification.css') }}">@endpush

@section('content')
    <div class="dashboard-content verification-overview">
        <header class="page-header"><div><p class="eyebrow">Your account</p><h1>Account details.</h1><p class="page-intro">Your account information remains available while you complete verification.</p></div></header>
        <section class="identity-panel">
            <dl class="identity-applicant-details">
                <div><dt>Name</dt><dd>{{ $account->name }}</dd></div><div><dt>Role</dt><dd>{{ ucfirst($account->role) }}</dd></div>
                <div><dt>Email address</dt><dd>{{ $account->email }} · {{ $account->email_verified_at ? 'Verified' : 'Not verified' }}</dd></div>
                <div><dt>Phone number</dt><dd>{{ $account->phone_number ?: 'Not provided' }} · {{ $account->phone_number && $account->phone_verified_at ? 'Verified' : 'Not verified' }}</dd></div>
            </dl>
            @if ($account->role === 'admin')
                <p>This is an administrator account. Identity requests are available in your admin workspace.</p>
            @elseif ($account->hasLegacyVerificationExemption())
                <p>This existing local account has a testing exemption. The individual checks above show their actual status.</p>
            @endif
            @if ($account->role !== 'admin')<a class="button button-primary" href="{{ route('verification.index') }}">View verification</a>@endif
        </section>
    </div>
@endsection
