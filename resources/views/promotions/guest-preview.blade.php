@extends('layouts.app')

@section('title', 'Discount preview')

@section('content')
    <div class="dashboard-content guest-preview-page">
        <header class="page-header">
            <div>
                <p class="eyebrow">Stay discount calculator</p>
                <h1>Check your discount</h1>
                <p class="page-intro">Select a property and stay dates to see eligible savings and your estimated final price.</p>
            </div>
        </header>

        @if ($errors->any())
            <div class="notice promotion-error-summary" role="alert">
                <strong>Please review the stay details.</strong>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        @if ($properties->isEmpty())
            <div class="empty-state promotion-empty">
                <h3>No published properties are available.</h3>
                <p>A host must publish a property before its price and promotions can be previewed.</p>
            </div>
        @else
            <div class="guest-preview-layout">
                @if ($preview && $property)
                    <section class="guest-stay-card" aria-labelledby="stay-property-heading">
                        <div class="guest-property-art">
                            @if ($property->cover_image_url)
                                <img src="{{ $property->cover_image_url }}" alt="" loading="lazy">
                            @else
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3.5 10 8.5-6 8.5 6v9.5a1 1 0 0 1-1 1h-15a1 1 0 0 1-1-1V10Z"/><path d="M9 20.5v-7h6v7"/></svg>
                            @endif
                        </div>
                        <div class="guest-property-copy">
                            <p class="eyebrow">Selected place</p>
                            <h2 id="stay-property-heading">{{ $property->title }}</h2>
                            <dl class="guest-property-facts">
                                <div><dt>Location</dt><dd>{{ $property->location }}</dd></div>
                                <div><dt>Host</dt><dd>{{ $property->host?->name }}</dd></div>
                                <div><dt>Nightly rate</dt><dd>৳{{ number_format((float) $property->nightly_rate, 2) }}</dd></div>
                                <div><dt>Stay</dt><dd>{{ $stay['nights'].' '.str('night')->plural($stay['nights']) }}</dd></div>
                            </dl>
                        </div>
                    </section>
                @endif

                <section class="guest-price-card" aria-labelledby="price-preview-heading">
                    <h2 id="price-preview-heading">Preview price and savings</h2>
                    <p>Enter your stay details and an optional coupon. Roost calculates the subtotal from the property's nightly rate.</p>

                    <form class="guest-preview-form" method="POST" action="{{ route('discount-preview.apply') }}">
                        @csrf
                        <div class="promotion-field property-search-field" data-property-search>
                            <label for="guest-preview-property-search">Search property</label>
                            <div class="property-search-combobox">
                                <input id="guest-preview-property-search" name="property_search" type="search" value="{{ $property ? $property->title.' — '.$property->location : old('property_search', '') }}" placeholder="Type a property name, location, or host" autocomplete="off" role="combobox" aria-autocomplete="list" aria-controls="guest-property-options" aria-expanded="false" required data-property-search-input>
                                <div class="property-search-results" id="guest-property-options" role="listbox" aria-label="Published properties" hidden data-property-results>
                                    @foreach ($properties as $availableProperty)
                                        @php($propertyLabel = $availableProperty->title.' — '.$availableProperty->location)
                                        <button class="property-search-option" type="button" role="option" aria-selected="false" data-property-option data-property-id="{{ $availableProperty->id }}" data-property-label="{{ $propertyLabel }}" data-property-search-text="{{ $propertyLabel.' '.$availableProperty->host?->name }}">
                                            <strong>{{ $availableProperty->title }}</strong>
                                            <span>{{ $availableProperty->location }} · Host: {{ $availableProperty->host?->name }}</span>
                                        </button>
                                    @endforeach
                                    <p class="property-search-empty" hidden data-property-empty>No matching published property found.</p>
                                </div>
                            </div>
                            <input name="property_id" type="hidden" value="{{ old('property_id', $property?->id) }}" data-property-id>
                            <small>Start typing, then choose a published property from the suggestions.</small>
                            @error('property_id')<p class="field-error">{{ $message }}</p>@enderror
                        </div>

                        <div class="promotion-field-pair">
                            <div class="promotion-field">
                                <label for="guest-check-in">Check-in</label>
                                <input id="guest-check-in" name="check_in" type="date" value="{{ old('check_in', $stay['check_in']) }}" min="{{ now()->format('Y-m-d') }}" required>
                                @error('check_in')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="promotion-field">
                                <label for="guest-check-out">Check-out</label>
                                <input id="guest-check-out" name="check_out" type="date" value="{{ old('check_out', $stay['check_out']) }}" min="{{ now()->addDay()->format('Y-m-d') }}" required>
                                @error('check_out')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div class="guest-subtotal-line">
                            <span>Base subtotal</span>
                            <strong>{{ $stay['base_subtotal'] !== null ? '৳'.number_format($stay['base_subtotal'], 2) : 'Calculated after valid dates' }}</strong>
                        </div>

                        <div class="guest-coupon-row">
                            <div class="promotion-field">
                                <label for="guest-coupon">Coupon code <span>(optional)</span></label>
                                <input id="guest-coupon" name="coupon_code" type="text" value="{{ old('coupon_code') }}" maxlength="64" placeholder="Enter a coupon" autocapitalize="characters">
                                @error('coupon_code')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <button class="button button-primary" type="submit">Check price</button>
                        </div>
                    </form>

                    @if ($preview)
                        <div class="guest-preview-result {{ $preview['eligible'] ? 'is-eligible' : 'is-ineligible' }}" role="status">
                            <div class="guest-preview-message">
                                <strong>{{ $preview['eligible'] ? 'Your discount is ready' : 'No eligible discount found' }}</strong>
                                <span>{{ $preview['explanation'] }}</span>
                            </div>
                            <dl class="guest-price-breakdown">
                                <div><dt>Stay subtotal</dt><dd>৳{{ number_format($preview['original_amount'], 2) }}</dd></div>
                                @if ($preview['eligible'])
                                    <div><dt>Discount · {{ $preview['promotion_code'] ?: $preview['promotion_name'] }}</dt><dd class="promotion-discount-amount">−৳{{ number_format($preview['discount_amount'], 2) }}</dd></div>
                                @endif
                                <div class="guest-price-total"><dt>Estimated final price</dt><dd>৳{{ number_format($preview['final_amount'], 2) }}</dd></div>
                            </dl>
                        </div>
                    @endif

                    <p class="guest-preview-note">This is a price preview only. It does not create a reservation, payment or promotion redemption.</p>
                </section>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/guest-discount-preview.js') }}" defer></script>
@endpush
