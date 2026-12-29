@extends('layouts.app')

@section('title', 'Find a place')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bookings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/published-reviews.css') }}">
    <link rel="stylesheet" href="{{ asset('css/property-search.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/property-search.js') }}" defer></script>
@endpush

@php
    $selectedAmenities = collect($filters['amenities'] ?? [])->map(fn ($id) => (int) $id)->all();
    $today = today()->format('Y-m-d');
    $tomorrow = today()->addDay()->format('Y-m-d');
@endphp

@section('content')
    <div class="dashboard-content booking-page search-page">
        <header class="page-header">
            <div>
                <p class="eyebrow">Plan your next stay · F3</p>
                <h1>Find a place</h1>
                <p class="page-intro">Search by destination, distance, dates, capacity, price, and amenities or safety features.</p>
            </div>
        </header>

        @if ($errors->any())
            <div class="search-errors" role="alert">
                <strong>Please adjust your search filters.</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form class="search-panel" method="GET" action="{{ route('properties.index') }}" data-property-search-form>
            <div class="search-row search-row-primary">
                <label class="search-field search-field-wide">
                    <span>Destination or keyword</span>
                    <input type="search" name="q" value="{{ old('q', $filters['q'] ?? '') }}" maxlength="120" placeholder="City, neighborhood, or cottage name">
                </label>
                <label class="search-field">
                    <span>Check-in</span>
                    <input type="date" name="check_in" min="{{ $today }}" value="{{ old('check_in', $filters['check_in'] ?? '') }}">
                </label>
                <label class="search-field">
                    <span>Check-out</span>
                    <input type="date" name="check_out" min="{{ $tomorrow }}" value="{{ old('check_out', $filters['check_out'] ?? '') }}">
                </label>
                <label class="search-field search-field-compact">
                    <span>Guests</span>
                    <input type="number" name="guests" min="1" max="1000" value="{{ old('guests', $filters['guests'] ?? '') }}" placeholder="Any">
                </label>
                <button class="button button-primary search-submit" type="submit">Search places</button>
            </div>

            <div class="search-row search-row-geo">
                <label class="search-field">
                    <span>Area preset</span>
                    <select name="area" data-search-area>
                        <option value="">Any location</option>
                        @foreach ($geoPresets as $presetKey => $preset)
                            <option value="{{ $presetKey }}" data-lat="{{ $preset['lat'] }}" data-lng="{{ $preset['lng'] }}" @selected(old('area', $filters['area'] ?? '') === $presetKey)>{{ $preset['label'] }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="search-field search-field-compact">
                    <span>Radius</span>
                    <select name="radius_km">
                        @foreach ($radiusOptions as $radius)
                            <option value="{{ $radius }}" @selected((int) old('radius_km', $filters['radius_km'] ?? config('geo.default_radius_km', 25)) === (int) $radius)>{{ $radius }} km</option>
                        @endforeach
                    </select>
                </label>
                <label class="search-field search-field-coord">
                    <span>Latitude</span>
                    <input type="number" name="latitude" step="0.000001" min="-90" max="90" value="{{ old('latitude', $filters['latitude'] ?? '') }}" placeholder="23.7925" data-search-lat>
                </label>
                <label class="search-field search-field-coord">
                    <span>Longitude</span>
                    <input type="number" name="longitude" step="0.000001" min="-180" max="180" value="{{ old('longitude', $filters['longitude'] ?? '') }}" placeholder="90.4078" data-search-lng>
                </label>
                <button class="button button-secondary search-near-me" type="button" data-near-me>Near me</button>
            </div>
            <p class="search-geo-status" data-geo-status role="status" aria-live="polite" hidden></p>

            <div class="search-row search-row-pricing">
                <label class="search-field search-field-compact">
                    <span>Min price (৳)</span>
                    <input type="number" name="min_price" min="0" step="100" value="{{ old('min_price', $filters['min_price'] ?? '') }}" placeholder="0">
                </label>
                <label class="search-field search-field-compact">
                    <span>Max price (৳)</span>
                    <input type="number" name="max_price" min="0" step="100" value="{{ old('max_price', $filters['max_price'] ?? '') }}" placeholder="Any">
                </label>
                <label class="search-field">
                    <span>Sort by</span>
                    <select name="sort">
                        @php $currentSort = old('sort', $filters['sort'] ?? 'recommended'); @endphp
                        <option value="recommended" @selected($currentSort === 'recommended')>Recommended</option>
                        <option value="distance" @selected($currentSort === 'distance')>Nearest first</option>
                        <option value="price_asc" @selected($currentSort === 'price_asc')>Price: Low to high</option>
                        <option value="price_desc" @selected($currentSort === 'price_desc')>Price: High to low</option>
                        <option value="rating_desc" @selected($currentSort === 'rating_desc')>Highest rated</option>
                        <option value="newest" @selected($currentSort === 'newest')>Newest listings</option>
                    </select>
                </label>
                <label class="search-toggle">
                    <input type="checkbox" name="instant_book" value="1" @checked(old('instant_book', $filters['instant_book'] ?? false))>
                    <span>Instant Book only</span>
                </label>
                @if ($activeFilterCount > 0 || ($filters['sort'] ?? 'recommended') !== 'recommended')
                    <a class="search-reset-link" href="{{ route('properties.index') }}">Reset filters</a>
                @endif
            </div>

            @if ($amenityCategories->isNotEmpty())
                <details class="search-amenities" @if ($selectedAmenities !== []) open @endif>
                    <summary>
                        <span>Amenities &amp; safety features</span>
                        @if ($selectedAmenities !== [])
                            <span class="search-amenity-count">{{ count($selectedAmenities) }} selected</span>
                        @endif
                    </summary>
                    <div class="search-amenity-groups">
                        @foreach ($amenityCategories as $category)
                            <fieldset class="search-amenity-group">
                                <legend>{{ $category->name }}</legend>
                                <div class="search-amenity-options">
                                    @foreach ($category->activeAmenities as $amenity)
                                        <label class="search-amenity-chip">
                                            <input type="checkbox" name="amenities[]" value="{{ $amenity->id }}" @checked(in_array($amenity->id, $selectedAmenities, true))>
                                            <span>{{ $amenity->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endforeach
                    </div>
                </details>
            @endif
        </form>

        <div class="search-results-bar">
            <p>
                <strong>{{ $properties->total() }}</strong>
                {{ $properties->total() === 1 ? 'place' : 'places' }} found
                @if ($activeFilterCount > 0)
                    <span>· {{ $activeFilterCount }} {{ $activeFilterCount === 1 ? 'filter' : 'filters' }} active</span>
                @endif
            </p>
            @if ($geoActive)
                <span class="search-geo-badge">Within {{ number_format((float) $filters['radius_km'], 0) }} km</span>
            @endif
        </div>

        @if ($properties->isEmpty())
            <div class="table-shell">
                <div class="empty-state">
                    <h3>No matching places found.</h3>
                    <p>Try widening your search radius, clearing an amenity filter, or picking different dates.</p>
                    @if ($activeFilterCount > 0)
                        <a class="button button-secondary" href="{{ route('properties.index') }}">Clear all filters</a>
                    @endif
                </div>
            </div>
        @else
            <div class="booking-place-grid">
                @foreach ($properties as $property)
                    <article class="property-card">
                        <div class="property-art">
                            @include('bookings.partials.property-art', ['property' => $property])
                            @if ($property->instant_book)<span class="status-pill">Instant Book</span>@endif
                            @if ($property->distance_km !== null)
                                <span class="search-distance-pill">{{ number_format((float) $property->distance_km, 1) }} km away</span>
                            @endif
                        </div>
                        <div class="property-details">
                            <h3>{{ $property->title }}</h3>
                            <p>{{ $property->location }}</p>
                            <a class="listing-review-score" href="{{ route('published-reviews.property', $property) }}"><span aria-hidden="true">★</span> {{ $property->review_count ? number_format($property->review_average, 1).' / 5' : 'No reviews yet' }} @if ($property->review_count)<span>({{ $property->review_count }} {{ str('review')->plural($property->review_count) }})</span>@endif</a>
                            @if ($property->amenities->isNotEmpty())
                                <ul class="search-card-amenities" aria-label="Highlights">
                                    @foreach ($property->amenities->take(3) as $amenity)
                                        <li>{{ $amenity->name }}</li>
                                    @endforeach
                                </ul>
                            @endif
                            <div class="property-meta">
                                <strong>৳{{ number_format((float) $property->nightly_rate) }}</strong>
                                <span>per night</span>
                                <span class="guest-capacity">{{ $property->guest_capacity }} guests</span>
                            </div>
                            @if (($property->minimum_nights ?? 1) > 1)
                                <p class="search-min-stay">Min {{ $property->minimum_nights }} nights</p>
                            @endif
                            <a class="booking-link" href="{{ route('properties.show', $property) }}" aria-label="View {{ $property->title }}">View place <span aria-hidden="true">→</span></a>
                        </div>
                    </article>
                @endforeach
            </div>
            {{ $properties->links('bookings.partials.pagination') }}
        @endif
    </div>
@endsection
