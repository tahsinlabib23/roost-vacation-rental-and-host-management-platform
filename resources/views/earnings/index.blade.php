@extends('layouts.app')

@section('title', 'Earnings & payout ledger')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/property-listings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/features.css') }}">
@endpush

@section('content')
    <div class="dashboard-content">
        <header class="page-header">
            <div>
                <p class="eyebrow">Host finances</p>
                <h1>Earnings &amp; payout ledger</h1>
                <p class="page-intro">Track gross stay revenue, 10% platform fees, damage deposit captures, and payout disbursements.</p>
            </div>
            @if ($isPrimaryHost)
                <a class="listing-secondary-button" href="{{ route('earnings.export') }}">Export CSV</a>
            @endif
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
            <article class="stat-card stat-green">
                <span class="stat-label">Available balance</span>
                <strong class="stat-value">৳{{ number_format($summary['available_balance'], 2) }}</strong>
                <span class="stat-note">Ready for payout</span>
            </article>
            <article class="stat-card stat-plain">
                <span class="stat-label">Gross revenue</span>
                <strong class="stat-value">৳{{ number_format($summary['gross_revenue'], 2) }}</strong>
                <span class="stat-note">Bookings &amp; deposit captures</span>
            </article>
            <article class="stat-card stat-amber">
                <span class="stat-label">Platform fees (10%)</span>
                <strong class="stat-value">৳{{ number_format($summary['platform_fees'], 2) }}</strong>
                <span class="stat-note">Service charges</span>
            </article>
            <article class="stat-card stat-blue">
                <span class="stat-label">Total paid out</span>
                <strong class="stat-value">৳{{ number_format($summary['paid_out'], 2) }}</strong>
                <span class="stat-note">Pending: ৳{{ number_format($summary['pending_payouts'], 2) }}</span>
            </article>
        </section>

        @if ($isPrimaryHost)
            <div class="feature-grid-2">
                <section class="feature-panel">
                    <h3>Add payout method</h3>
                    <form method="POST" action="{{ route('earnings.accounts.store') }}">
                        @csrf
                        <div class="feature-form-row">
                            <div class="feature-field">
                                <label for="method">Method</label>
                                <select id="method" name="method" class="feature-select" required>
                                    @foreach (\App\Models\PayoutAccount::METHODS as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="feature-field">
                                <label for="account_label">Account label</label>
                                <input id="account_label" name="account_label" type="text" class="feature-input" required placeholder="BRAC Bank Savings">
                            </div>
                            <div class="feature-field">
                                <label for="account_identifier">Account / Wallet number</label>
                                <input id="account_identifier" name="account_identifier" type="text" class="feature-input" required minlength="4" placeholder="01711000000">
                            </div>
                        </div>
                        <label class="permission-check" style="margin-top: 10px; max-width: 240px;">
                            <input type="checkbox" name="is_default" value="1" checked>
                            <span>Set as default payout account</span>
                        </label>
                        <button type="submit" class="listing-secondary-button" style="margin-top: 10px;">Save payout account</button>
                    </form>

                    @if ($payoutAccounts->isNotEmpty())
                        <div style="margin-top: 16px;">
                            <strong>Saved payout accounts</strong>
                            <ul class="timeline-list" style="margin-top: 8px;">
                                @foreach ($payoutAccounts as $account)
                                    <li class="timeline-item" style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                                        <span>
                                            <strong>{{ $account->account_label }}</strong> ({{ \App\Models\PayoutAccount::METHODS[$account->method] ?? $account->method }} · {{ $account->account_identifier_masked }})
                                            @if ($account->is_default)<span class="status-pill">Default</span>@endif
                                        </span>
                                        <form method="POST" action="{{ route('earnings.accounts.destroy', $account) }}">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn-danger-outline">Remove</button>
                                        </form>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </section>

                <section class="feature-panel">
                    <h3>Request payout</h3>
                    @if ($payoutAccounts->isEmpty())
                        <p>Add a payout method first before requesting a disbursement.</p>
                    @else
                        <form method="POST" action="{{ route('earnings.payouts.store') }}">
                            @csrf
                            <div class="feature-form-row">
                                <div class="feature-field">
                                    <label for="payout_account_id">Destination account</label>
                                    <select id="payout_account_id" name="payout_account_id" class="feature-select" required>
                                        @foreach ($payoutAccounts as $account)
                                            <option value="{{ $account->id }}">{{ $account->account_label }} ({{ $account->account_identifier_masked }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="feature-field">
                                    <label for="payout_amount">Amount (৳)</label>
                                    <input id="payout_amount" name="amount" type="number" step="0.01" min="100" max="{{ max(100, $summary['available_balance']) }}" class="feature-input" required>
                                </div>
                            </div>
                            <div class="feature-field" style="margin-top: 10px;">
                                <label for="payout_notes">Reference note</label>
                                <input id="payout_notes" name="notes" type="text" class="feature-input" placeholder="Monthly host withdrawal">
                            </div>
                            <button type="submit" class="button button-primary" style="margin-top: 10px;">Request payout</button>
                        </form>
                    @endif
                </section>
            </div>
        @endif

        <section class="feature-panel">
            <div class="feature-panel-header">
                <h2>Financial ledger entries</h2>
                <form method="GET" action="{{ route('earnings.index') }}" class="feature-actions">
                    <select name="property_id" class="feature-select" aria-label="Filter by property">
                        <option value="">All properties</option>
                        @foreach ($properties as $property)
                            <option value="{{ $property->id }}" @selected($propertyFilter === $property->id)>{{ $property->title }}</option>
                        @endforeach
                    </select>
                    <select name="entry_type" class="feature-select" aria-label="Filter by type">
                        <option value="">All entry types</option>
                        @foreach (['booking_gross', 'platform_fee', 'deposit_capture', 'refund_adjustment', 'payout_disbursement'] as $type)
                            <option value="{{ $type }}" @selected($typeFilter === $type)>{{ ucwords(str_replace('_', ' ', $type)) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="listing-secondary-button">Filter</button>
                </form>
            </div>

            @if ($entries->isEmpty())
                <div class="empty-state">
                    <h3>No ledger entries recorded yet.</h3>
                    <p>Confirmed bookings and payout requests automatically appear in your ledger.</p>
                </div>
            @else
                <div class="table-scroll">
                    <table class="reservation-table">
                        <thead>
                            <tr>
                                <th scope="col">Date</th>
                                <th scope="col">Type</th>
                                <th scope="col">Property</th>
                                <th scope="col">Description</th>
                                <th scope="col">Net effect</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($entries as $entry)
                                <tr>
                                    <td>{{ $entry->occurred_at?->format('M j, Y') }}</td>
                                    <td><span class="status-pill">{{ ucwords(str_replace('_', ' ', $entry->entry_type)) }}</span></td>
                                    <td>{{ $entry->property?->title ?? 'Account-wide' }}</td>
                                    <td>{{ $entry->description }}</td>
                                    <td class="amount-cell">{{ (float) $entry->net_effect >= 0 ? '+' : '-' }}৳{{ number_format(abs((float) $entry->net_effect), 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if ($isPrimaryHost && $payoutBatches->isNotEmpty())
            <section class="feature-panel">
                <h3>Payout batches</h3>
                <div class="table-scroll">
                    <table class="reservation-table">
                        <thead>
                            <tr>
                                <th scope="col">Reference</th>
                                <th scope="col">Account</th>
                                <th scope="col">Amount</th>
                                <th scope="col">Status</th>
                                <th scope="col">Requested</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($payoutBatches as $batch)
                                <tr>
                                    <td><strong>{{ $batch->reference_code }}</strong></td>
                                    <td>{{ $batch->payoutAccount?->account_label ?? '—' }}</td>
                                    <td class="amount-cell">৳{{ number_format((float) $batch->amount, 2) }}</td>
                                    <td><span class="status-pill status-{{ str($batch->status)->slug() }}">{{ ucfirst($batch->status) }}</span></td>
                                    <td>{{ $batch->requested_at?->format('M j, Y') }}</td>
                                    <td>
                                        @if ($batch->status === \App\Models\PayoutBatch::STATUS_PENDING)
                                            <form method="POST" action="{{ route('earnings.payouts.destroy', $batch) }}">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn-danger-outline">Remove</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
@endsection
