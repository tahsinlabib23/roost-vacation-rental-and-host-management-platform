@extends('layouts.app')
@section('title', 'Help')
@push('styles')<link rel="stylesheet" href="{{ asset('css/verification.css') }}"><link rel="stylesheet" href="{{ asset('css/core-pages.css') }}">@endpush
@section('content')
<div class="dashboard-content verification-overview core-page help-home">
<header class="page-header"><div><p class="eyebrow">Here to help</p><h1>Help &amp; guidance</h1><p class="page-intro">Clear answers to the next steps for your Roost account.</p></div><a class="core-secondary" href="{{ route('account.show') }}">Account details →</a></header>
<section class="core-help-banner"><span class="core-section-icon" aria-hidden="true">?</span><div><p class="eyebrow">Start here</p><h2>{{ $isStaff ? 'Review accounts with confidence.' : 'A verified account opens the door.' }}</h2><p>{{ $isStaff ? 'Open the identity queue to inspect submissions, record decisions and explain any corrections needed.' : 'Verify your email and phone, then submit an ID for admin approval. Your available features unlock automatically once every check is complete.' }}</p></div><a class="button button-primary" href="{{ $isStaff ? route('admin.identity.index') : route('verification.index') }}">{{ $isStaff ? 'Identity requests' : 'Open verification' }} →</a></section>
<section class="core-faq" aria-labelledby="help-faq-heading"><div class="section-heading"><div><p class="eyebrow">Quick answers</p><h2 id="help-faq-heading">Frequently asked questions</h2></div><span class="core-badge">Account verification</span></div>
<details open><summary>Why are my features locked?</summary><p>Guests and hosts need a verified email, a verified phone number, and an approved government-issued ID. Until then, verification, account details, this help page, and sign-out stay available.</p></details>
<details><summary>My email code has not arrived.</summary><p>Check the email address you entered and your spam folder. Use the latest six-digit code; it expires after five minutes. Wait 60 seconds before requesting a replacement.</p></details>
<details><summary>My SMS has not arrived.</summary><p>Check your phone number and allow a moment for delivery. You can request another code after 60 seconds. Only the latest code works, and it expires after five minutes. If sending is unavailable, contact the project administrator to check the SMS gateway.</p></details>
<details><summary>My ID is pending or rejected.</summary><p>Pending submissions wait for an administrator’s review. If rejected, read the reason and upload corrected images. A document upload alone does not verify your identity.</p></details>
<details><summary>My ID has been approved. What next?</summary><p>Once every check is complete, refresh the page to use the features allowed by your role. You do not need to register or sign in again.</p></details>
</section></div>
@endsection
