@extends('layouts.app')

@section('title', 'Welcome to Roost')

@push('styles')<link rel="stylesheet" href="{{ asset('css/verification.css') }}">@endpush
@push('styles')<link rel="stylesheet" href="{{ asset('css/core-pages.css') }}">@endpush

@section('content')
    <div class="dashboard-content verification-overview core-page welcome-home">
        <header class="page-header"><div><p class="eyebrow">Your Roost account</p><h1>Welcome, {{ $account->name }}.</h1><p class="page-intro">Your account is ready. Complete verification to start {{ $account->role === 'host' ? 'hosting' : 'planning a stay' }}.</p></div></header>
        @include('verification.partials.progress')
        <section class="identity-panel verification-locked-card">
            <span class="verification-status">Verification required</span>
            <h2>{{ $account->role === 'host' ? 'Host a place' : 'Plan a stay' }}</h2>
            <p>Complete phone verification and submit your government-issued ID for admin approval. Your main features will unlock after all checks are complete.</p>
            <button class="button button-secondary" type="button" disabled>{{ $account->role === 'host' ? 'Hosting locked' : 'Stay planning locked' }}</button>
            <a class="button button-primary" href="{{ route('verification.index') }}">Continue verification</a>
        </section>
        <p class="verification-access-note">You can still view your account details, get help, and sign out. After approval, refresh to see your unlocked features; no new login is required.</p>
    </div>
@endsection
