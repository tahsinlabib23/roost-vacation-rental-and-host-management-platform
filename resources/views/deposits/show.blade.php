@extends('layouts.app')

@section('title', 'Security deposit #' . $deposit->id)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/property-listings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/features.css') }}">
@endpush

@section('content')
    <div class="dashboard-content">
        <header class="page-header">
            <div>
                <p class="eyebrow">Booking #{{ $deposit->booking_id }} · {{ $deposit->property?->title }}</p>
                <h1>Security deposit #{{ $deposit->id }}</h1>
                <p class="page-intro">Status: <strong>{{ ucwords(str_replace('_', ' ', $deposit->status)) }}</strong> · Guest: {{ $deposit->guest?->name }}</p>
            </div>
            <div class="feature-actions">
                @can('delete', $deposit)
                    <form method="POST" action="{{ route('deposits.destroy', $deposit) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-danger-outline">Remove record</button>
                    </form>
                @endcan
                <a class="listing-back-link" href="{{ route('deposits.index') }}">All deposits</a>
            </div>
        </header>

        @if (session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="listing-error-summary" role="alert">
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="stats-grid">
            <article class="stat-card stat-plain">
                <span class="stat-label">Hold amount</span>
                <strong class="stat-value">৳{{ number_format((float) $deposit->hold_amount, 2) }}</strong>
            </article>
            <article class="stat-card stat-amber">
                <span class="stat-label">Claimed / captured</span>
                <strong class="stat-value">৳{{ number_format((float) $deposit->claimed_amount, 2) }}</strong>
            </article>
            <article class="stat-card stat-green">
                <span class="stat-label">Released to guest</span>
                <strong class="stat-value">৳{{ number_format((float) $deposit->released_amount, 2) }}</strong>
            </article>
            <article class="stat-card stat-blue">
                <span class="stat-label">Release due</span>
                <strong class="stat-value">{{ $deposit->release_due_at?->format('M j, Y') ?? '—' }}</strong>
            </article>
        </section>

        <div class="feature-grid-2">
            @can('manage', $deposit)
                @if ($deposit->status === \App\Models\SecurityDeposit::STATUS_HELD)
                    <section class="feature-panel">
                        <h3>Release full deposit</h3>
                        <p>No damage found? Release the entire hold back to the guest.</p>
                        <form method="POST" action="{{ route('deposits.release', $deposit) }}" class="feature-actions">
                            @csrf
                            <input type="text" name="notes" class="feature-input" placeholder="Optional inspection note">
                            <button type="submit" class="button button-primary">Release full ৳{{ number_format((float) $deposit->hold_amount, 2) }}</button>
                        </form>
                    </section>

                    <section class="feature-panel">
                        <h3>File a damage claim</h3>
                        <form method="POST" action="{{ route('deposits.claim', $deposit) }}">
                            @csrf
                            <div class="feature-field">
                                <label for="claimed_amount">Claim amount (max ৳{{ number_format((float) $deposit->hold_amount, 2) }})</label>
                                <input id="claimed_amount" name="claimed_amount" type="number" step="0.01" min="1" max="{{ $deposit->hold_amount }}" class="feature-input" required>
                            </div>
                            <div class="feature-field">
                                <label for="claim_reason">Damage reason</label>
                                <textarea id="claim_reason" name="claim_reason" class="feature-textarea" required minlength="10" placeholder="Describe the damage and repair cost"></textarea>
                            </div>
                            <div class="feature-field">
                                <label for="claim_evidence_notes">Evidence / receipt notes</label>
                                <input id="claim_evidence_notes" name="claim_evidence_notes" type="text" class="feature-input" placeholder="Invoice # or photo reference">
                            </div>
                            <button type="submit" class="btn-danger-outline" style="margin-top: 10px;">Submit damage claim</button>
                        </form>
                    </section>
                @endif
            @endcan

            @can('dispute', $deposit)
                @if ($deposit->status === \App\Models\SecurityDeposit::STATUS_CLAIM_PENDING)
                    <section class="feature-panel">
                        <h3>Dispute damage claim</h3>
                        <p>Host claimed <strong>৳{{ number_format((float) $deposit->claimed_amount, 2) }}</strong> for: {{ $deposit->claim_reason }}</p>
                        <form method="POST" action="{{ route('deposits.dispute', $deposit) }}">
                            @csrf
                            <div class="feature-field">
                                <label for="guest_dispute_note">Your dispute explanation</label>
                                <textarea id="guest_dispute_note" name="guest_dispute_note" class="feature-textarea" required minlength="10"></textarea>
                            </div>
                            <button type="submit" class="button button-primary" style="margin-top: 10px;">Submit dispute to admin</button>
                        </form>
                    </section>
                @endif
            @endcan

            @can('resolve', $deposit)
                @if (in_array($deposit->status, [\App\Models\SecurityDeposit::STATUS_CLAIM_PENDING, \App\Models\SecurityDeposit::STATUS_DISPUTED], true))
                    <section class="feature-panel">
                        <h3>Settle &amp; finalize deposit</h3>
                        @if ($deposit->guest_dispute_note)
                            <p><strong>Guest dispute:</strong> {{ $deposit->guest_dispute_note }}</p>
                        @endif
                        <form method="POST" action="{{ route('deposits.resolve', $deposit) }}">
                            @csrf
                            <div class="feature-field">
                                <label for="approved_capture_amount">Approved capture for host (৳)</label>
                                <input id="approved_capture_amount" name="approved_capture_amount" type="number" step="0.01" min="0" max="{{ $deposit->hold_amount }}" value="{{ $deposit->claimed_amount }}" class="feature-input" required>
                            </div>
                            <div class="feature-field">
                                <label for="resolution_notes">Resolution notes</label>
                                <textarea id="resolution_notes" name="resolution_notes" class="feature-textarea" required minlength="5"></textarea>
                            </div>
                            <button type="submit" class="button button-primary" style="margin-top: 10px;">Finalize settlement</button>
                        </form>
                    </section>
                @endif
            @endcan
        </div>

        <section class="feature-panel">
            <h3>Audit timeline</h3>
            <ul class="timeline-list">
                @foreach ($deposit->events as $event)
                    <li class="timeline-item">
                        <strong>{{ ucwords(str_replace('_', ' ', $event->action)) }}</strong>
                        @if ($event->amount !== null)
                            · ৳{{ number_format((float) $event->amount, 2) }}
                        @endif
                        @if ($event->notes)
                            <p style="margin: 4px 0;">{{ $event->notes }}</p>
                        @endif
                        <small>{{ $event->actor?->name ?? 'System' }} · {{ $event->created_at?->format('M j, Y g:i A') }}</small>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
@endsection
