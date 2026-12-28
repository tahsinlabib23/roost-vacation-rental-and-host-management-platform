@extends('layouts.app')

@section('title', 'Co-host management')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/property-listings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/features.css') }}">
@endpush

@section('content')
    <div class="dashboard-content">
        <header class="page-header">
            <div>
                <p class="eyebrow">Team &amp; delegation</p>
                <h1>Co-host management &amp; permissions</h1>
                <p class="page-intro">Invite trusted co-hosts to help manage specific properties with granular permission controls.</p>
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

        @if ($ownedProperties->isNotEmpty())
            <section class="feature-panel" aria-labelledby="invite-cohost-heading">
                <div class="feature-panel-header">
                    <div>
                        <p class="eyebrow">Delegate access</p>
                        <h2 id="invite-cohost-heading">Invite a co-host</h2>
                    </div>
                </div>
                <form method="POST" action="{{ route('cohosts.invite') }}">
                    @csrf
                    <div class="feature-form-row">
                        <div class="feature-field">
                            <label for="property_id">Property</label>
                            <select id="property_id" name="property_id" class="feature-select" required>
                                @foreach ($ownedProperties as $property)
                                    <option value="{{ $property->id }}">{{ $property->title }} ({{ $property->location }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="feature-field">
                            <label for="invited_email">Co-host email address</label>
                            <input id="invited_email" name="invited_email" type="email" class="feature-input" required placeholder="cohost@example.com">
                        </div>
                    </div>
                    <div class="permission-grid">
                        @foreach ($permissionFields as $field => $label)
                            <label class="permission-check">
                                <input type="checkbox" name="{{ $field }}" value="1" @checked(in_array($field, ['can_manage_listing', 'can_manage_bookings', 'can_manage_messages'], true))>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <button type="submit" class="button button-primary">Send co-host invitation</button>
                </form>
            </section>
        @endif

        @if ($managedCoHosts->isNotEmpty())
            <section class="feature-panel">
                <h2>Delegated co-hosts on your properties</h2>
                <div class="feature-grid-2">
                    @foreach ($managedCoHosts as $assignment)
                        <article class="feature-card">
                            <div class="feature-actions" style="justify-content: space-between;">
                                <strong>{{ $assignment->property?->title }}</strong>
                                <span class="status-pill status-{{ str($assignment->status)->slug() }}">{{ ucfirst($assignment->status) }}</span>
                            </div>
                            <p style="margin: 0;">Co-host: <strong>{{ $assignment->coHost?->name ?? $assignment->invited_email }}</strong> ({{ $assignment->invited_email }})</p>

                            @if ($assignment->status !== \App\Models\PropertyCoHost::STATUS_REVOKED)
                                <form method="POST" action="{{ route('cohosts.permissions.update', $assignment) }}">
                                    @csrf @method('PATCH')
                                    <div class="permission-grid">
                                        @foreach ($permissionFields as $field => $label)
                                            <label class="permission-check">
                                                <input type="checkbox" name="{{ $field }}" value="1" @checked($assignment->{$field})>
                                                <span>{{ $label }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <div class="feature-actions">
                                        <button type="submit" class="listing-secondary-button">Save permissions</button>
                                    </div>
                                </form>
                            @endif
                            <div class="feature-actions">
                                @if ($assignment->status !== \App\Models\PropertyCoHost::STATUS_REVOKED)
                                    <form method="POST" action="{{ route('cohosts.revoke', $assignment) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-danger-outline">Revoke access</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('cohosts.destroy', $assignment) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-danger-outline">Remove record</button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="feature-panel">
            <h2>Your co-host invitations &amp; assignments</h2>
            @if ($myInvitations->isEmpty())
                <div class="empty-state">
                    <h3>No co-host invitations yet.</h3>
                    <p>When another host invites you to help manage a property, you can accept or decline here.</p>
                </div>
            @else
                <div class="feature-grid-2">
                    @foreach ($myInvitations as $invitation)
                        <article class="feature-card">
                            <div class="feature-actions" style="justify-content: space-between;">
                                <strong>{{ $invitation->property?->title }}</strong>
                                <span class="status-pill status-{{ str($invitation->status)->slug() }}">{{ ucfirst($invitation->status) }}</span>
                            </div>
                            <p style="margin: 0;">Primary host: {{ $invitation->owner?->name }}</p>
                            <p style="margin: 0;"><small>Permissions: {{ implode(', ', $invitation->grantedPermissionLabels()) ?: 'None' }}</small></p>

                            @if ($invitation->status === \App\Models\PropertyCoHost::STATUS_PENDING)
                                <div class="feature-actions">
                                    <form method="POST" action="{{ route('cohosts.accept', $invitation) }}">
                                        @csrf
                                        <button type="submit" class="button button-primary">Accept invitation</button>
                                    </form>
                                    <form method="POST" action="{{ route('cohosts.decline', $invitation) }}">
                                        @csrf
                                        <button type="submit" class="btn-danger-outline">Decline</button>
                                    </form>
                                </div>
                            @elseif ($invitation->status === \App\Models\PropertyCoHost::STATUS_ACTIVE && $invitation->can_manage_listing && $invitation->property)
                                <a class="property-edit-link" href="{{ route('properties.edit', $invitation->property) }}">Edit delegated listing &rarr;</a>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
