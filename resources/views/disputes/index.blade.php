@extends('layouts.app')

@section('title', 'Disputes & mediation')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/property-listings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/features.css') }}">
    <link rel="stylesheet" href="{{ asset('css/disputes.css') }}">
@endpush

@section('content')
    <div class="dashboard-content dispute-page">
        <header class="page-header">
            <div>
                <p class="eyebrow">Dispute Resolution &amp; Mediation · F14</p>
                <h1>Disputes &amp; mediation portal</h1>
                <p class="page-intro">Submit damage claims, stay complaints, or billing disputes, exchange evidence, and request platform administrator mediation.</p>
            </div>
            <a class="listing-back-link" href="{{ route('dashboard') }}">Back to dashboard</a>
        </header>

        @if (session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="listing-error-summary" role="alert">
                <strong>Please check the dispute details.</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="stats-grid" aria-label="Dispute summary">
            <article class="stat-card stat-amber">
                <div class="stat-topline"><span class="stat-label">Open cases</span></div>
                <strong class="stat-value">{{ $summary['open_count'] }}</strong>
                <span class="stat-note">Awaiting response or review</span>
            </article>
            <article class="stat-card stat-blue">
                <div class="stat-topline"><span class="stat-label">Under mediation</span></div>
                <strong class="stat-value">{{ $summary['mediation_count'] }}</strong>
                <span class="stat-note">Escalated to platform admin</span>
            </article>
            <article class="stat-card stat-green">
                <div class="stat-topline"><span class="stat-label">Resolved cases</span></div>
                <strong class="stat-value">{{ $summary['resolved_count'] }}</strong>
                <span class="stat-note">Closed with final decision</span>
            </article>
            <article class="stat-card stat-plain">
                <div class="stat-topline"><span class="stat-label">Open claim volume</span></div>
                <strong class="stat-value">৳{{ number_format($summary['requested_total'], 2) }}</strong>
                <span class="stat-note">Total requested in active cases</span>
            </article>
        </section>

        @if ($eligibleBookings->isNotEmpty())
            <section class="feature-panel" id="open-dispute" aria-labelledby="open-dispute-heading">
                <div class="feature-panel-header">
                    <div>
                        <p class="eyebrow">File a new case</p>
                        <h2 id="open-dispute-heading">Open a dispute or claim</h2>
                    </div>
                </div>
                <form method="POST" action="{{ route('disputes.store') }}" enctype="multipart/form-data" class="dispute-form-grid">
                    @csrf
                    <div class="feature-field">
                        <label for="dispute-booking-id">Booking</label>
                        <select id="dispute-booking-id" name="booking_id" class="feature-select" required>
                            @foreach ($eligibleBookings as $booking)
                                @php
                                    $preselected = old('booking_id', $selectedBookingId);
                                @endphp
                                <option value="{{ $booking->id }}" @selected((int) $preselected === (int) $booking->id)>
                                    #{{ $booking->id }} · {{ $booking->property?->title }} ({{ $booking->check_in?->format('M j') }} – {{ $booking->check_out?->format('M j, Y') }} · {{ ucfirst($booking->status) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="feature-field">
                        <label for="dispute-category">Category</label>
                        <select id="dispute-category" name="category" class="feature-select" required>
                            @foreach ($categories as $key => $label)
                                <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="feature-field">
                        <label for="dispute-priority">Priority</label>
                        <select id="dispute-priority" name="priority" class="feature-select">
                            @foreach ($priorities as $key => $label)
                                <option value="{{ $key }}" @selected(old('priority', 'normal') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="feature-field">
                        <label for="dispute-amount">Requested amount (৳, optional)</label>
                        <input id="dispute-amount" name="requested_amount" type="number" step="0.01" min="0" max="1000000" class="feature-input" value="{{ old('requested_amount', 0) }}" placeholder="0.00">
                    </div>
                    <div class="feature-field dispute-field-full">
                        <label for="dispute-subject">Subject</label>
                        <input id="dispute-subject" name="subject" type="text" maxlength="180" class="feature-input" required value="{{ old('subject') }}" placeholder="Brief summary of the issue or damage claim">
                    </div>
                    <div class="feature-field dispute-field-full">
                        <label for="dispute-description">Detailed description</label>
                        <textarea id="dispute-description" name="description" class="feature-textarea" rows="4" maxlength="5000" required placeholder="Explain what happened, dates, and what resolution you are requesting.">{{ old('description') }}</textarea>
                    </div>
                    <div class="feature-field dispute-field-full">
                        <label for="dispute-attachment">Supporting evidence (optional · JPG, PNG, WebP, or PDF up to 5 MB)</label>
                        <input id="dispute-attachment" name="attachment" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="feature-input">
                    </div>
                    <div class="dispute-field-full">
                        <button type="submit" class="button button-primary">Submit dispute case</button>
                    </div>
                </form>
            </section>
        @endif

        <section class="feature-panel" aria-labelledby="disputes-table-heading">
            <div class="feature-panel-header">
                <div>
                    <p class="eyebrow">Case ledger</p>
                    <h2 id="disputes-table-heading">Dispute &amp; mediation cases</h2>
                </div>
                <form method="GET" action="{{ route('disputes.index') }}" class="feature-actions">
                    <input type="search" name="q" value="{{ $search }}" class="feature-input dispute-search-input" placeholder="Reference, subject, or place">
                    <select name="category" class="feature-select" aria-label="Filter by category">
                        <option value="">All categories</option>
                        @foreach ($categories as $key => $label)
                            <option value="{{ $key }}" @selected($categoryFilter === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="feature-select" aria-label="Filter by status">
                        <option value="">All statuses</option>
                        <option value="open_group" @selected($statusFilter === 'open_group')>All open cases</option>
                        <option value="resolved_group" @selected($statusFilter === 'resolved_group')>All resolved cases</option>
                        @foreach ($statusLabels as $key => $label)
                            <option value="{{ $key }}" @selected($statusFilter === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="listing-secondary-button">Filter</button>
                    @if ($statusFilter !== '' || $categoryFilter !== '' || $search !== '')
                        <a class="property-edit-link" href="{{ route('disputes.index') }}">Clear</a>
                    @endif
                </form>
            </div>

            @if ($disputes->isEmpty())
                <div class="empty-state">
                    <h3>No dispute cases found.</h3>
                    <p>When a guest complaint, damage claim, or mediation case is opened for your bookings, it will appear here.</p>
                </div>
            @else
                <div class="table-scroll">
                    <table class="reservation-table">
                        <thead>
                            <tr>
                                <th scope="col">Case</th>
                                <th scope="col">Place &amp; Booking</th>
                                <th scope="col">Category</th>
                                <th scope="col">Priority</th>
                                <th scope="col">Requested</th>
                                <th scope="col">Approved</th>
                                <th scope="col">Status</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($disputes as $dispute)
                                <tr>
                                    <td>
                                        <strong>{{ $dispute->reference_code }}</strong><br>
                                        <small>{{ \Illuminate\Support\Str::limit($dispute->subject, 48) }}</small>
                                    </td>
                                    <td>
                                        {{ $dispute->property?->title }}<br>
                                        <small>Booking #{{ $dispute->booking_id }}</small>
                                    </td>
                                    <td>{{ $dispute->categoryLabel() }}</td>
                                    <td><span class="priority-pill priority-{{ $dispute->priority }}">{{ $dispute->priorityLabel() }}</span></td>
                                    <td class="amount-cell">৳{{ number_format((float) $dispute->requested_amount, 2) }}</td>
                                    <td class="amount-cell">৳{{ number_format((float) $dispute->approved_amount, 2) }}</td>
                                    <td><span class="status-pill status-dispute-{{ str($dispute->status)->slug() }}">{{ $dispute->statusLabel() }}</span></td>
                                    <td><a class="property-edit-link" href="{{ route('disputes.show', $dispute) }}">Open case &rarr;</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
