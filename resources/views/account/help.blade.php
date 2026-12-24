@extends('layouts.app')

@section('title', 'Help')

@push('styles')<link rel="stylesheet" href="{{ asset('css/verification.css') }}">@endpush

@section('content')
    <div class="dashboard-content verification-overview">
        <header class="page-header"><div><p class="eyebrow">Roost support</p><h1>A little help.</h1><p class="page-intro">Find the next step for your account verification.</p></div></header>
        <section class="identity-panel"><h2>Why are my features locked?</h2><p>Guests and hosts need a verified email, a verified phone number, and an approved government-issued ID. Until then, verification, account details, this help page, and sign-out stay available.</p></section>
        <section class="identity-panel"><h2>My SMS has not arrived.</h2><p>Check your phone number and allow a moment for delivery. You can request another code after 60 seconds. Only the latest code works, and it expires after five minutes. If sending is unavailable, contact the project administrator to check the SMS gateway.</p></section>
        <section class="identity-panel"><h2>My ID is pending or rejected.</h2><p>Pending submissions wait for an administrator’s review. If rejected, read the reason and upload corrected images. A document upload alone does not verify your identity.</p></section>
        <section class="identity-panel"><h2>My ID has been approved.</h2><p>Once every check is complete, refresh the page to use the features allowed by your role. You do not need to register or sign in again.</p></section>
        @if ($isStaff)<a class="button button-primary" href="{{ route('admin.identity.index') }}">Open identity requests</a>@else<a class="button button-primary" href="{{ route('verification.index') }}">Open verification</a>@endif
    </div>
@endsection
