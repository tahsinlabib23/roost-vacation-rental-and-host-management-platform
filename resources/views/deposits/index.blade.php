@extends('layouts.app')

@section('title', 'Security deposits')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/property-listings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/features.css') }}">
@endpush

@section('content')
    <div class="dashboard-content">
        <header class="page-header">
            <div>
                <p class="eyebrow">Protection &amp; holds</p>
                <h1>Damage deposits &amp; security holds</h1>
                <p class="page-intro">Authorize refundable security holds, release them after checkout, or file and resolve damage claims.</p>
            </div>
            <a class="listing-back-link" href="{{ route('dashboard') }}">Back to dashboard</a>
        </header>

        @if (session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="listing-error-summary" role="alert">
                <strong>Please check the deposit details.</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="stats-grid" aria-label="Security deposit summary">
            <article class="stat-card stat-green">
                <div class="stat-topline"><span class="stat-label">Active holds</span></div>
                <strong class="stat-value">৳{{ number_format($summary['held_total'], 2) }}</strong>
                <span class="stat-note">Currently held on stays</span>
            </article>
            <article class="stat-card stat-amber">
                <div class="stat-topline"><span class="stat-label">Pending claims</span></div>
                <strong class="stat-value">{{ $summary['claim_pending_count'] }}</strong>
                <span class="stat-note">Awaiting guest review or settlement</span>
            </article>
            <article class="stat-card stat-blue">
                <div class="stat-topline"><span class="stat-label">Disputed holds</span></div>
                <strong class="stat-value">{{ $summary['disputed_count'] }}</strong>
                <span class="stat-note">Escalated to platform admin</span>
            </article>
            <article class="stat-card stat-plain">
                <div class="stat-topline"><span class="stat-label">Released to guests</span></div>
                <strong class="stat-value">৳{{ number_format($summary['released_total'], 2) }}</strong>
                <span class="stat-note">Total refunded</span>
            </article>
        </section>

        @if ($eligibleBookings->isNotEmpty())
            <section class="feature-panel" aria-labelledby="place-hold-heading">
                <div class="feature-panel-header">
                    <div>
                        <p class="eyebrow">Host &amp; co-host action</p>
                        <h2 id="place-hold-heading">Place a security deposit hold</h2>
                    </div>
                </div>
                <form method="POST" action="{{ route('deposits.store') }}" class="feature-form-row">
                    @csrf
                    <div class="feature-field">
                        <label for="booking_id">Confirmed / completed booking</label>
                        <select id="booking_id" name="booking_id" class="feature-select" required>
                            @foreach ($eligibleBookings as $booking)
                                <option value="{{ $booking->id }}">
                                    #{{ $booking->id }} · {{ $booking->property?->title }} ({{ $booking->guest?->name }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="feature-field">
                        <label for="hold_amount">Hold amount (৳)</label>
                        <input id="hold_amount" name="hold_amount" type="number" step="0.01" min="100" max="500000" class="feature-input" required placeholder="5000">
                    </div>
                    <div class="feature-field">
                        <label for="notes">Hold note</label>
                        <input id="notes" name="notes" type="text" maxlength="500" class="feature-input" placeholder="Standard refundable damage hold">
                    </div>
                    <button type="submit" class="button button-primary">Authorize hold</button>
                </form>
            </section>
        @endif

        @if ($bookableProperties->isNotEmpty())
            <section class="feature-panel" id="book-stay" aria-labelledby="book-stay-heading">
                <div class="feature-panel-header">
                    <div>
                        <p class="eyebrow">Guest action</p>
                        <h2 id="book-stay-heading">Book a stay</h2>
                    </div>
                </div>
                <form method="POST" action="{{ route('bookings.legacy-store') }}" class="feature-form-row">
                    @csrf
                    <div class="feature-field">
                        <label for="booking-property-id">Property</label>
                        <select id="booking-property-id" name="property_id" class="feature-select" required>
                            @foreach ($bookableProperties as $place)
                                <option value="{{ $place->id }}" @selected(old('property_id') == $place->id)>
                                    {{ $place->title }} — {{ $place->location }} (৳{{ number_format((float) $place->nightly_rate) }}/night, max {{ $place->guest_capacity }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="feature-field">
                        <label for="booking-check-in">Check-in</label>
                        <input id="booking-check-in" name="check_in" type="date" class="feature-input" required value="{{ old('check_in', now()->addDay()->toDateString()) }}">
                    </div>
                    <div class="feature-field">
                        <label for="booking-check-out">Check-out</label>
                        <input id="booking-check-out" name="check_out" type="date" class="feature-input" required value="{{ old('check_out', now()->addDays(4)->toDateString()) }}">
                    </div>
                    <div class="feature-field">
                        <label for="booking-guest-count">Guests</label>
                        <input id="booking-guest-count" name="guest_count" type="number" min="1" max="30" class="feature-input" required value="{{ old('guest_count', 2) }}">
                    </div>
                    <button type="submit" class="button button-primary">Confirm booking</button>
                </form>
            </section>
        @endif

        <section class="feature-panel" aria-labelledby="deposits-table-heading">
            <div class="feature-panel-header">
                <div>
                    <p class="eyebrow">Ledger</p>
                    <h2 id="deposits-table-heading">Security deposit records</h2>
                </div>
                <form method="GET" action="{{ route('deposits.index') }}" class="feature-actions">
                    <select name="status" class="feature-select" aria-label="Filter by status">
                        <option value="">All statuses</option>
                        @foreach (['held', 'claim_pending', 'disputed', 'released', 'partially_captured', 'captured', 'resolved'] as $st)
                            <option value="{{ $st }}" @selected($statusFilter === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="listing-secondary-button">Filter</button>
                </form>
            </div>

            @if ($deposits->isEmpty())
                <div class="empty-state">
                    <h3>No security deposit holds yet.</h3>
                    <p>Authorized deposit holds for bookings will appear here with full claim and release tracking.</p>
                </div>
            @else
                <div class="table-scroll">
                    <table class="reservation-table">
                        <thead>
                            <tr>
                                <th scope="col">Booking &amp; Place</th>
                                <th scope="col">Guest</th>
                                <th scope="col">Held</th>
                                <th scope="col">Claimed</th>
                                <th scope="col">Released</th>
                                <th scope="col">Status</th>
                                <th scope="col">Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($deposits as $deposit)
                                <tr>
                                    <td>
                                        <strong>Booking #{{ $deposit->booking_id }}</strong><br>
                                        <small>{{ $deposit->property?->title }}</small>
                                    </td>
                                    <td>{{ $deposit->guest?->name }}</td>
                                    <td class="amount-cell">৳{{ number_format((float) $deposit->hold_amount, 2) }}</td>
                                    <td class="amount-cell">৳{{ number_format((float) $deposit->claimed_amount, 2) }}</td>
                                    <td class="amount-cell">৳{{ number_format((float) $deposit->released_amount, 2) }}</td>
                                    <td><span class="status-pill status-{{ str($deposit->status)->slug() }}">{{ ucwords(str_replace('_', ' ', $deposit->status)) }}</span></td>
                                    <td>
                                        <div class="feature-actions">
                                            <a class="property-edit-link" href="{{ route('deposits.show', $deposit) }}">Manage &rarr;</a>
                                            @can('delete', $deposit)
                                                <form method="POST" action="{{ route('deposits.destroy', $deposit) }}">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn-danger-outline">Remove</button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
