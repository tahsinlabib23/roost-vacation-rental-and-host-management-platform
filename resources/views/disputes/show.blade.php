@extends('layouts.app')

@section('title', $dispute->reference_code.' · Dispute case')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/property-listings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/features.css') }}">
    <link rel="stylesheet" href="{{ asset('css/disputes.css') }}">
@endpush

@section('content')
    <div class="dashboard-content dispute-page">
        <header class="page-header">
            <div>
                <p class="eyebrow">Case {{ $dispute->reference_code }} · {{ $dispute->categoryLabel() }}</p>
                <h1>{{ $dispute->subject }}</h1>
                <p class="page-intro">
                    {{ $dispute->property?->title }} · Booking #{{ $dispute->booking_id }}
                    ({{ $dispute->booking?->check_in?->format('M j') }} – {{ $dispute->booking?->check_out?->format('M j, Y') }})
                </p>
            </div>
            <div class="feature-actions">
                <span class="priority-pill priority-{{ $dispute->priority }}">{{ $dispute->priorityLabel() }}</span>
                <span class="status-pill status-dispute-{{ str($dispute->status)->slug() }}">{{ $dispute->statusLabel() }}</span>
                <a class="listing-back-link" href="{{ route('disputes.index') }}">&larr; All disputes</a>
            </div>
        </header>

        @if (session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="listing-error-summary" role="alert">
                <strong>Please check your submission.</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="dispute-layout">
            <div class="dispute-main">
                @if ($dispute->isResolved())
                    <section class="dispute-resolution-banner" aria-label="Final mediation decision">
                        <p class="eyebrow">Final decision · {{ $dispute->resolved_at?->format('M j, Y g:i A') }}</p>
                        <h2>{{ $dispute->statusLabel() }}</h2>
                        <p class="dispute-resolution-amount">Approved settlement: <strong>৳{{ number_format((float) $dispute->approved_amount, 2) }}</strong></p>
                        @if ($dispute->resolution_summary)
                            <p class="dispute-prose">{{ $dispute->resolution_summary }}</p>
                        @endif
                    </section>
                @endif

                <section class="feature-panel" aria-labelledby="case-summary-heading">
                    <h2 id="case-summary-heading">Case summary</h2>
                    <p class="dispute-prose">{{ $dispute->description }}</p>
                    @if ($dispute->securityDeposit)
                        <p class="dispute-linked-note">
                            Linked security deposit hold:
                            <a href="{{ route('deposits.show', $dispute->securityDeposit) }}">Deposit #{{ $dispute->securityDeposit->id }} (৳{{ number_format((float) $dispute->securityDeposit->hold_amount, 2) }} · {{ ucwords(str_replace('_', ' ', $dispute->securityDeposit->status)) }}) &rarr;</a>
                        </p>
                    @endif
                </section>

                <section class="feature-panel" aria-labelledby="timeline-heading">
                    <h2 id="timeline-heading">Mediation timeline &amp; evidence</h2>
                    <div class="dispute-timeline">
                        @forelse ($dispute->messages as $entry)
                            <article class="dispute-entry dispute-entry-{{ $entry->entry_type }}{{ $entry->is_internal ? ' is-internal' : '' }}">
                                <header class="dispute-entry-header">
                                    <div>
                                        <strong>{{ $entry->sender?->name ?? 'System' }}</strong>
                                        <span class="dispute-entry-role">{{ ucfirst($entry->sender?->role ?? 'system') }}</span>
                                        @if ($entry->is_internal)
                                            <span class="dispute-internal-badge">Internal admin note</span>
                                        @elseif ($entry->entry_type === 'decision')
                                            <span class="dispute-entry-badge">Decision</span>
                                        @elseif ($entry->entry_type === 'status_change')
                                            <span class="dispute-entry-badge">Status update</span>
                                        @elseif ($entry->entry_type === 'evidence')
                                            <span class="dispute-entry-badge">Evidence</span>
                                        @endif
                                    </div>
                                    <time datetime="{{ $entry->created_at?->toIso8601String() }}">{{ $entry->created_at?->format('M j, Y g:i A') }}</time>
                                </header>
                                <p class="dispute-prose">{{ $entry->body }}</p>
                                @if ($entry->attachment_path)
                                    <a class="dispute-attachment-link" href="{{ route('disputes.evidence', [$dispute, $entry]) }}">
                                        Download evidence: {{ $entry->attachment_name ?: 'attachment' }}
                                    </a>
                                @endif
                            </article>
                        @empty
                            <p>No timeline updates yet.</p>
                        @endforelse
                    </div>
                </section>

                @can('reply', $dispute)
                    <section class="feature-panel" aria-labelledby="reply-heading">
                        <h2 id="reply-heading">Post a response or upload evidence</h2>
                        <form method="POST" action="{{ route('disputes.messages.store', $dispute) }}" enctype="multipart/form-data" class="dispute-reply-form">
                            @csrf
                            <div class="feature-field">
                                <label for="reply-body">Message</label>
                                <textarea id="reply-body" name="body" class="feature-textarea" rows="4" maxlength="3000" required placeholder="Share facts, receipts, check-in photos, or your proposed resolution.">{{ old('body') }}</textarea>
                            </div>
                            <div class="feature-field">
                                <label for="reply-attachment">Evidence file (optional · JPG, PNG, WebP, or PDF up to 5 MB)</label>
                                <input id="reply-attachment" name="attachment" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="feature-input">
                            </div>
                            @if ($canViewInternal)
                                <label class="permission-check">
                                    <input type="checkbox" name="is_internal" value="1" @checked(old('is_internal'))>
                                    <span>Internal mediation note (visible to administrators only)</span>
                                </label>
                            @endif
                            <button type="submit" class="button button-primary">Post update</button>
                        </form>
                    </section>
                @endcan
            </div>

            <aside class="dispute-sidebar">
                <section class="feature-panel" aria-labelledby="facts-heading">
                    <h3 id="facts-heading">Case facts</h3>
                    <dl class="dispute-facts">
                        <div><dt>Reference</dt><dd>{{ $dispute->reference_code }}</dd></div>
                        <div><dt>Opened by</dt><dd>{{ $dispute->openedBy?->name }} ({{ ucfirst($dispute->openedBy?->role ?? '') }})</dd></div>
                        <div><dt>Respondent</dt><dd>{{ $dispute->againstUser?->name }} ({{ ucfirst($dispute->againstUser?->role ?? '') }})</dd></div>
                        <div><dt>Requested</dt><dd>৳{{ number_format((float) $dispute->requested_amount, 2) }}</dd></div>
                        <div><dt>Approved</dt><dd>৳{{ number_format((float) $dispute->approved_amount, 2) }}</dd></div>
                        <div><dt>Mediator</dt><dd>{{ $dispute->assignedAdmin?->name ?? 'Unassigned' }}</dd></div>
                        <div><dt>Opened</dt><dd>{{ $dispute->created_at?->format('M j, Y') }}</dd></div>
                        @if ($dispute->escalated_at)
                            <div><dt>Escalated</dt><dd>{{ $dispute->escalated_at->format('M j, Y') }}</dd></div>
                        @endif
                    </dl>
                </section>

                @can('escalate', $dispute)
                    <section class="feature-panel" aria-labelledby="escalate-heading">
                        <h3 id="escalate-heading">Request admin mediation</h3>
                        <p class="dispute-side-note">If you cannot reach an agreement directly, escalate this case to a Roost administrator for formal review.</p>
                        <form method="POST" action="{{ route('disputes.escalate', $dispute) }}" class="dispute-reply-form">
                            @csrf
                            <div class="feature-field">
                                <label for="escalate-reason">Reason (optional)</label>
                                <textarea id="escalate-reason" name="reason" class="feature-textarea" rows="2" maxlength="1000" placeholder="Briefly explain why mediation is needed."></textarea>
                            </div>
                            <button type="submit" class="button button-secondary">Escalate to administrator</button>
                        </form>
                    </section>
                @endcan

                @can('mediate', $dispute)
                    <section class="feature-panel dispute-admin-panel" aria-labelledby="mediate-heading">
                        <p class="eyebrow">Administrator intervention</p>
                        <h3 id="mediate-heading">Mediation controls</h3>

                        @if ((int) $dispute->assigned_admin_id !== (int) auth()->id())
                            <form method="POST" action="{{ route('disputes.assign', $dispute) }}" class="dispute-assign-form">
                                @csrf
                                <button type="submit" class="button button-secondary">Assign case to me</button>
                            </form>
                        @endif

                        <form method="POST" action="{{ route('disputes.resolve', $dispute) }}" class="dispute-reply-form">
                            @csrf
                            <div class="feature-field">
                                <label for="outcome_status">Resolution outcome</label>
                                <select id="outcome_status" name="outcome_status" class="feature-select" required>
                                    @foreach ($resolutionOutcomes as $value => $label)
                                        <option value="{{ $value }}" @selected(old('outcome_status') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="feature-field">
                                <label for="approved_amount">Approved settlement amount (৳)</label>
                                <input id="approved_amount" name="approved_amount" type="number" step="0.01" min="0" max="1000000" class="feature-input" required value="{{ old('approved_amount', $dispute->requested_amount) }}">
                            </div>
                            <div class="feature-field">
                                <label for="resolution_summary">Decision summary</label>
                                <textarea id="resolution_summary" name="resolution_summary" class="feature-textarea" rows="4" maxlength="3000" required placeholder="Explain the evidence reviewed and reasoning for this decision.">{{ old('resolution_summary') }}</textarea>
                            </div>
                            @if ($dispute->securityDeposit && in_array($dispute->securityDeposit->status, [\App\Models\SecurityDeposit::STATUS_CLAIM_PENDING, \App\Models\SecurityDeposit::STATUS_DISPUTED], true))
                                <label class="permission-check">
                                    <input type="checkbox" name="sync_deposit" value="1" checked>
                                    <span>Also settle linked deposit #{{ $dispute->securityDeposit->id }} (max ৳{{ number_format((float) $dispute->securityDeposit->hold_amount, 2) }})</span>
                                </label>
                            @endif
                            <button type="submit" class="button button-primary">Issue final decision</button>
                        </form>
                    </section>
                @endcan

                @can('reopen', $dispute)
                    <section class="feature-panel" aria-labelledby="reopen-heading">
                        <h3 id="reopen-heading">Reopen case</h3>
                        <form method="POST" action="{{ route('disputes.reopen', $dispute) }}" class="dispute-reply-form">
                            @csrf
                            <div class="feature-field">
                                <label for="reopen-reason">Reason for reopening</label>
                                <textarea id="reopen-reason" name="reason" class="feature-textarea" rows="2" maxlength="1000" required placeholder="New evidence received or appeal under review."></textarea>
                            </div>
                            <button type="submit" class="button button-secondary">Reopen for mediation</button>
                        </form>
                    </section>
                @endcan
            </aside>
        </div>
    </div>
@endsection
