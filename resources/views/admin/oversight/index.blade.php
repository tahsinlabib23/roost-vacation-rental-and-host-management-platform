@extends('layouts.app')

@section('title', 'Platform oversight & analytics')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/property-listings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/features.css') }}">
@endpush

@section('content')
    <div class="dashboard-content">
        <header class="page-header">
            <div>
                <p class="eyebrow">Administrator workspace</p>
                <h1>Platform oversight &amp; analytics</h1>
                <p class="page-intro">Monitor marketplace health, revenue, disputed security holds, pending payouts, and listing/user compliance.</p>
            </div>
            <a class="listing-back-link" href="{{ route('dashboard') }}">Back to dashboard</a>
        </header>

        @if (session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="listing-error-summary" role="alert">
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="stats-grid" aria-label="Platform analytics">
            <article class="stat-card stat-green">
                <span class="stat-label">Gross booking volume</span>
                <strong class="stat-value">৳{{ number_format($metrics['gross_booking_volume'], 2) }}</strong>
                <span class="stat-note">Platform fees: ৳{{ number_format($metrics['platform_fee_revenue'], 2) }}</span>
            </article>
            <article class="stat-card stat-blue">
                <span class="stat-label">Users &amp; hosts</span>
                <strong class="stat-value">{{ $metrics['total_users'] }}</strong>
                <span class="stat-note">{{ $metrics['hosts_count'] }} hosts · {{ $metrics['guests_count'] }} guests · {{ $metrics['suspended_users'] }} suspended</span>
            </article>
            <article class="stat-card stat-plain">
                <span class="stat-label">Listings</span>
                <strong class="stat-value">{{ $metrics['published_properties'] }} / {{ $metrics['total_properties'] }}</strong>
                <span class="stat-note">{{ $metrics['suspended_properties'] }} suspended · {{ $metrics['active_co_hosts_count'] }} active co-hosts</span>
            </article>
            <article class="stat-card stat-amber">
                <span class="stat-label">Open escalations</span>
                <strong class="stat-value">{{ ($metrics['disputed_deposits_count'] ?? 0) + ($metrics['open_disputes_count'] ?? 0) }} open</strong>
                <span class="stat-note">{{ $metrics['disputed_deposits_count'] }} deposit · {{ $metrics['open_disputes_count'] ?? 0 }} disputes ({{ $metrics['under_mediation_disputes_count'] ?? 0 }} in mediation)</span>
            </article>
        </section>

        <div class="feature-grid-2">
            <section class="feature-panel">
                <h3>Top neighborhoods</h3>
                @if ($metrics['top_neighborhoods']->isEmpty())
                    <p>No property locations recorded yet.</p>
                @else
                    <div class="table-scroll">
                        <table class="reservation-table">
                            <thead>
                                <tr>
                                    <th scope="col">Neighborhood</th>
                                    <th scope="col">Listings</th>
                                    <th scope="col">Avg nightly rate</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($metrics['top_neighborhoods'] as $row)
                                    <tr>
                                        <td><strong>{{ $row->location }}</strong></td>
                                        <td>{{ $row->property_count }}</td>
                                        <td class="amount-cell">৳{{ number_format((float) $row->avg_rate, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="feature-panel">
                <h3>Disputed security deposits ({{ $disputedDeposits->count() }})</h3>
                @if ($disputedDeposits->isEmpty())
                    <p>No disputed security deposits awaiting review.</p>
                @else
                    <div class="table-scroll">
                        <table class="reservation-table">
                            <thead>
                                <tr>
                                    <th scope="col">Property</th>
                                    <th scope="col">Claimed</th>
                                    <th scope="col">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($disputedDeposits as $deposit)
                                    <tr>
                                        <td>{{ $deposit->property?->title }}<br><small>Guest: {{ $deposit->guest?->name }}</small></td>
                                        <td class="amount-cell">৳{{ number_format((float) $deposit->claimed_amount, 2) }}</td>
                                        <td><a class="property-edit-link" href="{{ route('deposits.show', $deposit) }}">Resolve &rarr;</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <section class="feature-panel">
            <div class="feature-panel-header">
                <h3>Active dispute mediation cases ({{ ($openDisputes ?? collect())->count() }})</h3>
                <a class="property-edit-link" href="{{ route('disputes.index') }}">Open portal &rarr;</a>
            </div>
            @if (($openDisputes ?? collect())->isEmpty())
                <p>No active dispute cases awaiting review.</p>
            @else
                <div class="table-scroll">
                    <table class="reservation-table">
                        <thead>
                            <tr>
                                <th scope="col">Case</th>
                                <th scope="col">Place &amp; Parties</th>
                                <th scope="col">Category</th>
                                <th scope="col">Status</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($openDisputes as $dispute)
                                <tr>
                                    <td><strong>{{ $dispute->reference_code }}</strong><br><small>{{ \Illuminate\Support\Str::limit($dispute->subject, 45) }}</small></td>
                                    <td>{{ $dispute->property?->title }}<br><small>{{ $dispute->openedBy?->name }} vs {{ $dispute->againstUser?->name }}</small></td>
                                    <td>{{ $dispute->categoryLabel() }}</td>
                                    <td><span class="status-pill">{{ $dispute->statusLabel() }}</span></td>
                                    <td><a class="property-edit-link" href="{{ route('disputes.show', $dispute) }}">Mediate &rarr;</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="feature-panel">
            <h3>Pending payout disbursements</h3>
            @if ($pendingPayouts->isEmpty())
                <p>All host payout requests have been processed.</p>
            @else
                <div class="table-scroll">
                    <table class="reservation-table">
                        <thead>
                            <tr>
                                <th scope="col">Reference</th>
                                <th scope="col">Host</th>
                                <th scope="col">Account</th>
                                <th scope="col">Amount</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pendingPayouts as $batch)
                                <tr>
                                    <td><strong>{{ $batch->reference_code }}</strong></td>
                                    <td>{{ $batch->host?->name }}</td>
                                    <td>{{ $batch->payoutAccount?->account_label ?? '—' }}</td>
                                    <td class="amount-cell">৳{{ number_format((float) $batch->amount, 2) }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('admin.oversight.payouts.paid', $batch) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="button button-primary">Mark paid</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="feature-panel">
            <h3>Property listing moderation</h3>
            <div class="table-scroll">
                <table class="reservation-table">
                    <thead>
                        <tr>
                            <th scope="col">Property</th>
                            <th scope="col">Host</th>
                            <th scope="col">Status</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($properties as $property)
                            <tr>
                                <td><strong>{{ $property->title }}</strong><br><small>{{ $property->location }}</small></td>
                                <td>{{ $property->host?->name }}</td>
                                <td><span class="status-pill status-{{ str($property->status)->slug() }}">{{ ucfirst($property->status) }}</span></td>
                                <td>
                                    <form method="POST" action="{{ route('admin.oversight.properties.toggle', $property) }}" class="feature-actions">
                                        @csrf @method('PATCH')
                                        <input type="text" name="reason" class="feature-input" placeholder="Moderation reason" style="max-width: 220px;">
                                        <button type="submit" class="listing-secondary-button">{{ $property->status === 'suspended' ? 'Restore' : 'Suspend' }}</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="feature-panel">
            <h3>User account oversight</h3>
            <div class="table-scroll">
                <table class="reservation-table">
                    <thead>
                        <tr>
                            <th scope="col">User</th>
                            <th scope="col">Role</th>
                            <th scope="col">State</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $account)
                            <tr>
                                <td><strong>{{ $account->name }}</strong><br><small>{{ $account->email }}</small></td>
                                <td>{{ ucfirst($account->role) }}</td>
                                <td><span class="status-pill">{{ $account->is_suspended ? 'Suspended' : 'Active' }}</span></td>
                                <td>
                                    @if ((int) $account->id !== (int) auth()->id())
                                        <div class="feature-actions">
                                            <form method="POST" action="{{ route('admin.oversight.users.toggle', $account) }}" class="feature-actions">
                                                @csrf @method('PATCH')
                                                <input type="text" name="reason" class="feature-input" placeholder="Reason" style="max-width: 180px;">
                                                <button type="submit" class="listing-secondary-button">{{ $account->is_suspended ? 'Reinstate' : 'Suspend' }}</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.oversight.users.destroy', $account) }}">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn-danger-outline">Remove</button>
                                            </form>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="feature-panel">
            <h3>Co-host assignments</h3>
            @if ($coHosts->isEmpty())
                <p>No co-host assignments on the platform.</p>
            @else
                <div class="table-scroll">
                    <table class="reservation-table">
                        <thead>
                            <tr>
                                <th scope="col">Co-host</th>
                                <th scope="col">Property</th>
                                <th scope="col">Owner</th>
                                <th scope="col">Status</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($coHosts as $assignment)
                                <tr>
                                    <td><strong>{{ $assignment->coHost?->name ?? $assignment->invited_email }}</strong><br><small>{{ $assignment->invited_email }}</small></td>
                                    <td>{{ $assignment->property?->title ?? '—' }}</td>
                                    <td>{{ $assignment->owner?->name ?? '—' }}</td>
                                    <td><span class="status-pill status-{{ str($assignment->status)->slug() }}">{{ ucfirst($assignment->status) }}</span></td>
                                    <td>
                                        <div class="feature-actions">
                                            @if (in_array($assignment->status, [\App\Models\PropertyCoHost::STATUS_ACTIVE, \App\Models\PropertyCoHost::STATUS_SUSPENDED], true))
                                                <form method="POST" action="{{ route('admin.oversight.cohosts.toggle', $assignment) }}">
                                                    @csrf @method('PATCH')
                                                    <button type="submit" class="listing-secondary-button">{{ $assignment->status === \App\Models\PropertyCoHost::STATUS_SUSPENDED ? 'Reinstate co-host' : 'Suspend co-host' }}</button>
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('admin.oversight.cohosts.destroy', $assignment) }}">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn-danger-outline">Remove</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="feature-panel">
            <h3>Recent moderation audit log</h3>
            @if ($moderationLog->isEmpty())
                <p>No moderation actions recorded yet.</p>
            @else
                <ul class="timeline-list">
                    @foreach ($moderationLog as $entry)
                        <li class="timeline-item" style="display: flex; justify-content: space-between; align-items: center; gap: 12px;">
                            <div>
                                <strong>{{ ucwords(str_replace('_', ' ', $entry->action)) }}</strong> · {{ $entry->target_type }} #{{ $entry->target_id }}
                                @if ($entry->reason)<p style="margin: 4px 0;">{{ $entry->reason }}</p>@endif
                                <small>{{ $entry->admin?->name ?? 'Admin' }} · {{ $entry->created_at?->format('M j, Y g:i A') }}</small>
                            </div>
                            <div class="feature-actions">
                                @if (in_array($entry->action, ['suspend_user', 'reinstate_user', 'suspend_property', 'restore_property', 'suspend_cohost', 'reinstate_cohost', 'approve_payout'], true))
                                    <form method="POST" action="{{ route('admin.oversight.logs.undo', $entry) }}">
                                        @csrf
                                        <button type="submit" class="listing-secondary-button">Undo</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.oversight.logs.destroy', $entry) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-danger-outline">Remove</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
