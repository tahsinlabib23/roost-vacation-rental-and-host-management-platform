@extends('layouts.app')

@section('title', 'Verify your identity')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/verification.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/identity-verification.js') }}" defer></script>
@endpush

@section('content')
    <div class="dashboard-content verification-overview">
        <header class="page-header">
            <div>
                <p class="eyebrow">Your account · Identity verification</p>
                <h1>Verify your identity.</h1>
                <p class="page-intro">Submit your government-issued ID for a private admin review.</p>
            </div>
            <a class="button button-secondary" href="{{ route('verification.index') }}">Back to verification</a>
        </header>

        @if (session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="error-summary" role="alert" tabindex="-1" data-error-summary>
                <strong>Please review your ID submission.</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                <p>Please reselect your document images before submitting again.</p>
            </div>
        @endif
        @if ($legacyExempt)
            <div class="notice"><strong>Existing local testing account</strong><p>Your local verification exemption remains active. Submitting an image does not imply that it has been approved.</p></div>
        @endif
        @if (! $prerequisitesMet)
            <section class="identity-panel">
                <h2>Complete the earlier checks first.</h2>
                @if ($emailVerified)
                    <p>Verify your phone number before submitting an identity document.</p>
                    <a class="button button-primary" href="{{ route('verification.phone.show') }}">Verify phone number</a>
                @else
                    <p>Your account needs a verified email and phone number before you can submit an ID. Contact support if you cannot complete your email verification.</p>
                @endif
            </section>
        @endif

        @if ($latestSubmission)
            <section class="identity-panel" aria-labelledby="identity-status-heading">
                <div class="verification-progress-heading">
                    <h2 id="identity-status-heading">Your latest submission</h2>
                    <span class="verification-status{{ $latestSubmission->isApproved() ? ' verification-status-complete' : '' }}">{{ $latestSubmission->status_label }}</span>
                </div>
                @if ($latestSubmission->status === 'rejected')
                    <p><strong>Reason for rejection:</strong> {{ $latestSubmission->rejection_reason ?: 'Please contact support for clarification before resubmitting.' }}</p>
                    <p>Correct the issue and upload new images using the form below.</p>
                @elseif ($latestSubmission->isApproved())
                    <p>Your identity has been approved. You do not need to submit another document.</p>
                @else
                    <p>Your submission is pending admin review. Your identity check stays incomplete until approval. Another submission is available only if this one is rejected.</p>
                @endif
            </section>
        @endif

        @if ($canSubmit)
            <section class="identity-panel" aria-labelledby="identity-form-heading">
                <h2 id="identity-form-heading">{{ $latestSubmission ? 'Submit corrected documents' : 'Your identity document' }}</h2>
                <p>Use clear, readable images of your original document. National IDs need both sides; passports need the photo page.</p>
                <form class="auth-form identity-upload-form" action="{{ route('verification.identity.store') }}" method="POST" enctype="multipart/form-data" data-identity-form>
                    @csrf
                    <div class="field">
                        <label for="legal_name">Legal name *</label>
                        <input id="legal_name" name="legal_name" type="text" maxlength="120" autocomplete="name" required value="{{ old('legal_name', $latestSubmission?->legal_name) }}" placeholder="Name exactly as shown on your ID" @error('legal_name') aria-invalid="true" aria-describedby="legal-name-error" @enderror>
                        @error('legal_name')<p class="field-error" id="legal-name-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="field">
                        <label for="document_type">Document type *</label>
                        <select id="document_type" name="document_type" required data-document-type>
                            @foreach ($documentTypes as $value => $label)
                                <option value="{{ $value }}" @selected(old('document_type', $latestSubmission?->document_type ?? 'national_id') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('document_type')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="identity-upload-grid">
                        <div class="field identity-upload-box">
                            <label for="document_front" data-front-label>Front image or passport photo page *</label>
                            <input id="document_front" name="document_front" type="file" accept="image/jpeg,image/png,image/webp" required aria-describedby="identity-image-help" @error('document_front') aria-invalid="true" @enderror>
                            @error('document_front')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="field identity-upload-box" data-back-box>
                            <label for="document_back">National ID back image <span data-back-required>*</span></label>
                            <input id="document_back" name="document_back" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="identity-image-help" data-back-input @required(old('document_type', $latestSubmission?->document_type ?? 'national_id') === 'national_id') @error('document_back') aria-invalid="true" @enderror>
                            <small data-back-help>Required for National ID; leave empty for Passport.</small>
                            @error('document_back')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <p class="identity-upload-help" id="identity-image-help">JPG, PNG, or WEBP · Maximum 5 MB per image. Documents are private and can be viewed only by you and authorized administrators. Upload fresh images for each submission.</p>
                    <button class="button button-primary" type="submit">{{ $latestSubmission ? 'Resubmit for review' : 'Submit for review' }}</button>
                </form>
            </section>
        @endif

        <section class="identity-panel" aria-labelledby="identity-history-heading">
            <h2 id="identity-history-heading">Submission history</h2>
            @forelse ($history as $submission)
                <article class="identity-history-item">
                    <div class="verification-progress-heading">
                        <h3>{{ $submission->document_type_label }} · {{ $submission->legal_name }}</h3>
                        <span class="verification-status">{{ $submission->status_label }}</span>
                    </div>
                    <p>Submitted {{ $submission->submitted_at->format('M j, Y, g:i A') }}@if ($submission->reviewed_at) · Reviewed {{ $submission->reviewed_at->format('M j, Y, g:i A') }}@endif</p>
                    @if ($submission->status === 'rejected')
                        <p><strong>Reason:</strong> {{ $submission->rejection_reason ?: 'No reason recorded.' }}</p>
                    @endif
                    <div class="identity-document-links">
                        <a href="{{ route('verification.identity.document', [$submission, 'front']) }}" target="_blank" rel="noopener noreferrer">View {{ $submission->document_type === 'passport' ? 'passport photo page' : 'front image' }} <span class="sr-only">(opens in a new tab)</span></a>
                        @if ($submission->document_back_path)
                            <a href="{{ route('verification.identity.document', [$submission, 'back']) }}" target="_blank" rel="noopener noreferrer">View back image <span class="sr-only">(opens in a new tab)</span></a>
                        @endif
                    </div>
                </article>
            @empty
                <p>You have not submitted an identity document yet.</p>
            @endforelse
            @if ($history->hasPages())
                <nav class="identity-history-pages" aria-label="Identity submission history pages">
                    <span>Showing {{ $history->firstItem() }}–{{ $history->lastItem() }} of {{ $history->total() }}</span>
                    <div>
                        @if (! $history->onFirstPage())<a class="button button-secondary" href="{{ $history->previousPageUrl() }}">Previous</a>@endif
                        @if ($history->hasMorePages())<a class="button button-secondary" href="{{ $history->nextPageUrl() }}">Next</a>@endif
                    </div>
                </nav>
            @endif
        </section>
    </div>
@endsection
