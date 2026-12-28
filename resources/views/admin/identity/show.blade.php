@extends('layouts.app')

@section('title', 'Review identity request')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/verification.css') }}">
@endpush

@section('content')
    <div class="dashboard-content verification-overview">
        <header class="page-header"><div><p class="eyebrow">Administrator workspace · Request #{{ $submission->id }}</p><h1>Review identity.</h1><p class="page-intro">Check the applicant details and document images before deciding.</p></div><a class="button button-secondary" href="{{ route('admin.identity.index') }}">Back to requests</a></header>
        @if (session('status'))<div class="notice notice-success" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="error-summary" role="alert" tabindex="-1" data-error-summary><strong>The decision could not be saved.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <section class="identity-panel" aria-labelledby="identity-applicant-heading">
            <div class="verification-progress-heading"><h2 id="identity-applicant-heading">{{ $submission->legal_name }}</h2><span class="verification-status">{{ $submission->status_label }}</span></div>
            <dl class="identity-applicant-details">
                <div><dt>Account name</dt><dd>{{ $applicant->name }}</dd></div><div><dt>Role</dt><dd>{{ ucfirst($applicant->role) }}</dd></div>
                <div><dt>Email</dt><dd>{{ $applicant->email }} · {{ $applicant->email_verified_at ? 'Verified' : 'Not verified' }}</dd></div>
                <div><dt>Phone</dt><dd>{{ $applicant->phone_number ?: 'Not provided' }} · {{ $applicant->phone_number && $applicant->phone_verified_at ? 'Verified' : 'Not verified' }}</dd></div>
                <div><dt>Document type</dt><dd>{{ $submission->document_type_label }}</dd></div><div><dt>Submitted</dt><dd>{{ $submission->submitted_at->format('M j, Y, g:i A') }}</dd></div>
            </dl>
            @if ($legacyExempt)<p><strong>Local testing exemption:</strong> Earlier verification prerequisites are waived for this existing test account. The actual email and phone checks are shown above.</p>@endif
        </section>
        <section class="identity-panel" aria-labelledby="identity-document-heading">
            <h2 id="identity-document-heading">Private document images</h2><p>Only the applicant and authorized administrators can access these images.</p>
            <div class="identity-document-grid">
                @foreach ($documents as $document)
                    <figure class="identity-document-preview"><figcaption>{{ $document['label'] }}</figcaption>
                        @if ($document['available'])
                            <div class="identity-document-viewport" tabindex="0" role="region" aria-label="{{ $document['label'] }} image preview. Scroll to inspect the whole image.">
                                <img src="{{ route('verification.identity.document', [$submission, $document['side']]) }}" alt="{{ $document['label'] }} submitted for private identity review" loading="lazy" referrerpolicy="no-referrer">
                            </div>
                            <p class="identity-preview-help">Scroll within the preview for tall images.</p>
                            <a href="{{ route('verification.identity.document', [$submission, $document['side']]) }}" target="_blank" rel="noopener noreferrer">Open full-size image <span class="sr-only">in a new tab</span></a>
                        @else
                            <p class="identity-document-missing">The required image is missing. Approval is unavailable. Reject with instructions to upload a complete document.</p>
                        @endif
                    </figure>
                @endforeach
            </div>
        </section>
        @if ($canReview)
            <section class="identity-panel" aria-labelledby="identity-decision-heading">
                <h2 id="identity-decision-heading">Record your decision</h2><p>Check that the document is readable and the legal name matches the submitted ID. A saved decision cannot be edited.</p>
                @if (! $prerequisitesMet)<div class="notice">Email and phone verification are incomplete. Approval is unavailable; you can reject with an explanation.</div>@endif
                <div class="identity-decision-grid">
                    <form class="identity-decision-form" method="POST" action="{{ route('admin.identity.decide', $submission) }}">
                        @csrf @method('PATCH')<input type="hidden" name="decision" value="approved">
                        <h3>Approve identity</h3><p>Record that the document passed your review.</p>
                        <label class="identity-review-confirm" for="approve-confirm"><input id="approve-confirm" name="confirm_review" type="checkbox" value="1" required @disabled(! $canApprove)><span>I reviewed the applicant details and all required document images. *</span></label>
                        <button class="button button-primary" type="submit" @disabled(! $canApprove)>Approve identity</button>
                    </form>
                    <form class="identity-decision-form auth-form" method="POST" action="{{ route('admin.identity.decide', $submission) }}">
                        @csrf @method('PATCH')<input type="hidden" name="decision" value="rejected">
                        <h3>Reject submission</h3><div class="field"><label for="rejection_reason">Reason for rejection *</label><textarea id="rejection_reason" name="rejection_reason" rows="4" maxlength="1000" required placeholder="Explain what the applicant needs to correct.">{{ old('rejection_reason') }}</textarea></div>
                        <label class="identity-review-confirm" for="reject-confirm"><input id="reject-confirm" name="confirm_review" type="checkbox" value="1" required><span>I reviewed this submission and explained what needs correcting. *</span></label>
                        <button class="button button-secondary" type="submit">Reject and allow resubmission</button>
                    </form>
                </div>
            </section>
        @elseif ($submission->reviewed_at)
            <section class="identity-panel"><h2>Saved decision</h2><p><strong>{{ $submission->status_label }}</strong> by {{ $submission->reviewer?->name ?? 'Former administrator' }} on {{ $submission->reviewed_at->format('M j, Y, g:i A') }}.</p>@if ($submission->rejection_reason !== null)<p><strong>Reason:</strong> {{ $submission->rejection_reason }}</p>@endif<p>This decision is read-only.</p></section>
        @else
            <section class="identity-panel"><h2>This request cannot be reviewed.</h2><p>A newer submission exists or this request is no longer pending.</p>@if ($latestSubmissionId && (int) $latestSubmissionId !== (int) $submission->id)<a class="button button-secondary" href="{{ route('admin.identity.show', $latestSubmissionId) }}">Open latest submission</a>@endif</section>
        @endif
        @if ($previousSubmissions->isNotEmpty())
            <section class="identity-panel"><h2>Other submissions from this applicant</h2>@foreach ($previousSubmissions as $previous)<article class="identity-history-item"><h3>{{ $previous->document_type_label }} · {{ $previous->status_label }}</h3><p>{{ $previous->submitted_at->format('M j, Y, g:i A') }}@if ($previous->reviewer) · Reviewed by {{ $previous->reviewer->name }}@endif</p>@if ($previous->rejection_reason !== null)<p>{{ $previous->rejection_reason }}</p>@endif<a href="{{ route('admin.identity.show', $previous) }}">View submission #{{ $previous->id }}</a></article>@endforeach</section>
        @endif
    </div>
@endsection
