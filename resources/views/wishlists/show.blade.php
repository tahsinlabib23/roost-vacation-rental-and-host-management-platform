@extends('layouts.app')

@section('title', $collection->name)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/property-listings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/features.css') }}">
@endpush

@section('content')
    <div class="dashboard-content">
        <header class="page-header">
            <div>
                <p class="eyebrow">{{ $collection->neighborhood ?: 'Neighborhood collection' }} · By {{ $collection->user?->name }}</p>
                <h1>{{ $collection->name }}</h1>
                @if ($collection->description)
                    <p class="page-intro">{{ $collection->description }}</p>
                @endif
            </div>
            <div class="feature-actions">
                @if ($collection->is_public && $collection->share_token)
                    <span class="status-pill status-published">Public share: {{ route('wishlists.shared', $collection->share_token) }}</span>
                @endif
                <a class="listing-back-link" href="{{ route('wishlists.index') }}">All wishlists</a>
            </div>
        </header>

        @if (session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif

        @if ($isOwner)
            <section class="feature-panel">
                <div class="feature-panel-header">
                    <h3>Collection settings</h3>
                    <form method="POST" action="{{ route('wishlists.destroy', $collection) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-danger-outline">Delete collection</button>
                    </form>
                </div>
                <form method="POST" action="{{ route('wishlists.update', $collection) }}" class="feature-form-row">
                    @csrf @method('PUT')
                    <div class="feature-field">
                        <label for="edit-name">Name</label>
                        <input id="edit-name" name="name" type="text" class="feature-input" required value="{{ $collection->name }}">
                    </div>
                    <div class="feature-field">
                        <label for="edit-neighborhood">Neighborhood</label>
                        <input id="edit-neighborhood" name="neighborhood" type="text" class="feature-input" value="{{ $collection->neighborhood }}">
                    </div>
                    <div class="feature-field">
                        <label for="edit-description">Notes</label>
                        <input id="edit-description" name="description" type="text" class="feature-input" value="{{ $collection->description }}">
                    </div>
                    <label class="permission-check">
                        <input type="checkbox" name="is_public" value="1" @checked($collection->is_public)>
                        <span>Public share link</span>
                    </label>
                    <button type="submit" class="button button-primary">Update</button>
                </form>
            </section>
        @endif

        <section class="feature-panel">
            <h2>Saved stays ({{ $collection->items->count() }})</h2>
            @if ($collection->items->isEmpty())
                <div class="empty-state">
                    <h3>No stays in this collection yet.</h3>
                    <p>Browse stays on the Wishlists page to add properties here.</p>
                </div>
            @else
                <div class="feature-grid-3">
                    @foreach ($collection->items as $item)
                        <article class="feature-card">
                            <span class="status-pill">{{ \App\Models\WishlistItem::PRIORITIES[$item->priority] ?? 'Shortlisted' }}</span>
                            <h3>{{ $item->property?->title }}</h3>
                            <p style="margin: 0;">{{ $item->property?->location }} · <strong>৳{{ number_format((float) ($item->property?->nightly_rate ?? 0)) }}</strong> / night</p>
                            @if ($item->note)
                                <p style="margin: 0;"><small>Note: {{ $item->note }}</small></p>
                            @endif
                            @if ($isOwner && $item->property)
                                <form method="POST" action="{{ route('wishlists.items.destroy', [$collection, $item->property]) }}" style="margin-top: auto;">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-danger-outline">Remove</button>
                                </form>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
