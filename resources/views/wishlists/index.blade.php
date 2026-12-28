@extends('layouts.app')

@section('title', 'Wishlists & neighborhood collections')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/property-listings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/features.css') }}">
@endpush

@section('content')
    <div class="dashboard-content">
        <header class="page-header">
            <div>
                <p class="eyebrow">Travel planning</p>
                <h1>Wishlists &amp; neighborhood collections</h1>
                <p class="page-intro">Organize your favorite stays by neighborhood, add trip notes, and share public boards.</p>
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

        <section class="feature-panel" aria-labelledby="new-collection-heading">
            <div class="feature-panel-header">
                <div>
                    <p class="eyebrow">Create a board</p>
                    <h2 id="new-collection-heading">New neighborhood collection</h2>
                </div>
            </div>
            <form method="POST" action="{{ route('wishlists.store') }}">
                @csrf
                <div class="feature-form-row">
                    <div class="feature-field">
                        <label for="collection-name">Collection name</label>
                        <input id="collection-name" name="name" type="text" class="feature-input" required maxlength="120" placeholder="Gulshan Weekend Retreat">
                    </div>
                    <div class="feature-field">
                        <label for="collection-neighborhood">Neighborhood / area</label>
                        <input id="collection-neighborhood" name="neighborhood" type="text" class="feature-input" maxlength="120" placeholder="Gulshan, Dhaka">
                    </div>
                    <div class="feature-field">
                        <label for="collection-description">Trip notes</label>
                        <input id="collection-description" name="description" type="text" class="feature-input" maxlength="1000" placeholder="Quiet apartments near restaurants">
                    </div>
                </div>
                <div class="feature-actions" style="margin-top: 12px;">
                    <label class="permission-check">
                        <input type="checkbox" name="is_public" value="1">
                        <span>Make collection shareable via link</span>
                    </label>
                    <button type="submit" class="button button-primary">Create collection</button>
                </div>
            </form>
        </section>

        <section class="feature-panel" aria-labelledby="your-collections-heading">
            <div class="feature-panel-header">
                <div>
                    <p class="eyebrow">Saved boards</p>
                    <h2 id="your-collections-heading">Your collections ({{ $collections->count() }})</h2>
                </div>
            </div>

            @if ($collections->isEmpty())
                <div class="empty-state">
                    <h3>No collections yet.</h3>
                    <p>Create a neighborhood collection above or quick-save any published stay below.</p>
                </div>
            @else
                <div class="feature-grid-3">
                    @foreach ($collections as $collection)
                        <article class="feature-card">
                            <div class="feature-actions" style="justify-content: space-between;">
                                <span class="status-pill">{{ $collection->neighborhood ?: 'General' }}</span>
                                <span class="status-pill">{{ $collection->items->count() }} {{ \Illuminate\Support\Str::plural('stay', $collection->items->count()) }}</span>
                            </div>
                            <h3>{{ $collection->name }}</h3>
                            @if ($collection->description)
                                <p style="margin: 0;">{{ $collection->description }}</p>
                            @endif
                            <div class="feature-actions" style="margin-top: auto;">
                                <a class="property-edit-link" href="{{ route('wishlists.show', $collection) }}">Open collection &rarr;</a>
                                @if ($collection->is_public && $collection->share_token)
                                    <a class="listing-secondary-button" href="{{ route('wishlists.shared', $collection->share_token) }}">Share link</a>
                                @endif
                                <form method="POST" action="{{ route('wishlists.destroy', $collection) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-danger-outline">Remove</button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="feature-panel" aria-labelledby="browse-stays-heading">
            <div class="feature-panel-header">
                <div>
                    <p class="eyebrow">Discover by neighborhood</p>
                    <h2 id="browse-stays-heading">Browse published stays</h2>
                </div>
                <form method="GET" action="{{ route('wishlists.index') }}" class="feature-actions">
                    <select name="neighborhood" class="feature-select" aria-label="Filter by neighborhood">
                        <option value="">All neighborhoods</option>
                        @foreach ($neighborhoods as $loc)
                            <option value="{{ $loc }}" @selected($neighborhoodFilter === $loc)>{{ $loc }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="listing-secondary-button">Filter</button>
                </form>
            </div>

            @if ($browseProperties->isEmpty())
                <div class="empty-state">
                    <h3>No published stays match this neighborhood filter.</h3>
                </div>
            @else
                <div class="feature-grid-3">
                    @foreach ($browseProperties as $property)
                        <article class="feature-card">
                            <span class="status-pill">{{ $property->location }}</span>
                            <h3>{{ $property->title }}</h3>
                            <p style="margin: 0;"><strong>৳{{ number_format((float) $property->nightly_rate) }}</strong> / night · Up to {{ $property->guest_capacity }} guests</p>

                            <form method="POST" action="{{ route('wishlists.quick-save', $property) }}">
                                @csrf
                                <button type="submit" class="listing-secondary-button">
                                    {{ $savedPropertyIds->contains($property->id) ? 'Saved in neighborhood' : 'Quick save to neighborhood' }}
                                </button>
                            </form>

                            @if ($collections->isNotEmpty())
                                <form method="POST" action="{{ route('wishlists.items.store', $collections->first()) }}" class="feature-actions" onsubmit="this.action = this.dataset.baseUrl.replace('__ID__', this.querySelector('select').value)" data-base-url="{{ route('wishlists.items.store', ['collection' => '__ID__']) }}">
                                    @csrf
                                    <input type="hidden" name="property_id" value="{{ $property->id }}">
                                    <select class="feature-select" aria-label="Choose collection">
                                        @foreach ($collections as $col)
                                            <option value="{{ $col->id }}">{{ $col->name }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="button button-primary">Add to board</button>
                                </form>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
