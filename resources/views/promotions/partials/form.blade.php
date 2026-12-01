@php
    $editing = isset($promotion) && $promotion->exists;
    $selectedMethod = old('application_method', $promotion->application_method ?? 'code');
    $storedType = $promotion->promotion_type ?? 'general';
    $selectedType = old('promotion_type', in_array($storedType, \App\Models\Promotion::COUPON_TYPES, true) ? $storedType : 'general');
    $selectedSeason = old('season', $promotion->season ?? 'winter');
    $selectedStatus = old('status', $promotion->status ?? 'draft');
@endphp

@if ($errors->any())
    <div class="notice promotion-error-summary" role="alert">
        <strong>Please review the highlighted fields.</strong>
        <span>{{ $errors->first() }}</span>
    </div>
@endif

<form class="promotion-form" method="POST" action="{{ $editing ? route('promotions.update', $promotion) : route('promotions.store') }}" data-promotion-form data-editing="{{ $editing ? 'true' : 'false' }}" data-season-definitions='@json($seasonDefinitions)' novalidate>
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <fieldset class="promotion-method-picker">
        <legend class="sr-only">Promotion application method</legend>
        <label class="promotion-method-option">
            <input type="radio" name="application_method" value="code" @checked($selectedMethod === 'code')>
            <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 13.5 13.5 20.5 3.5 10.5V3.5h7l10 10Z"/><circle cx="8" cy="8" r="1.5"/></svg>Coupon code</span>
        </label>
        <label class="promotion-method-option">
            <input type="radio" name="application_method" value="automatic" @checked($selectedMethod === 'automatic')>
            <span><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5.5" width="17" height="15" rx="2"/><path d="M7.5 3.5v4M16.5 3.5v4M3.5 10h17"/></svg>Seasonal discount</span>
        </label>
    </fieldset>
    @error('application_method')<p class="field-error">{{ $message }}</p>@enderror

    <div class="promotion-form-grid">
        <section class="promotion-form-card" aria-labelledby="promotion-details-heading">
            <h2 id="promotion-details-heading" data-details-heading>{{ $selectedMethod === 'automatic' ? 'Seasonal discount details' : 'Coupon details' }}</h2>

            <div class="promotion-field">
                <label for="promotion-name"><span data-name-label>{{ $selectedMethod === 'automatic' ? 'Discount name' : 'Promotion name' }}</span> <span class="required-marker" aria-hidden="true">*</span></label>
                <input id="promotion-name" name="name" type="text" value="{{ old('name', $promotion->name ?? '') }}" maxlength="160" required @error('name') aria-invalid="true" @enderror>
                @error('name')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="promotion-field" data-code-field>
                <label for="promotion-code">Coupon code <span class="required-marker" aria-hidden="true">*</span></label>
                <input id="promotion-code" name="code" type="text" value="{{ old('code', $promotion->code ?? '') }}" maxlength="64" placeholder="EARLYBIRD15" autocapitalize="characters" @error('code') aria-invalid="true" @enderror>
                <small>Guests enter this code during price review.</small>
                @error('code')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="promotion-field" data-season-field hidden>
                <label for="promotion-season">Season <span class="required-marker" aria-hidden="true">*</span></label>
                <select id="promotion-season" name="season" data-season-select @error('season') aria-invalid="true" @enderror>
                    @foreach ($seasonOptions as $seasonKey => $seasonLabel)
                        <option value="{{ $seasonKey }}" @selected($selectedSeason === $seasonKey)>{{ $seasonLabel }}</option>
                    @endforeach
                </select>
                <small>The availability dates are filled automatically from the selected season.</small>
                @error('season')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="promotion-field">
                <label for="promotion-property">Property <span class="required-marker" aria-hidden="true">*</span></label>
                <select id="promotion-property" name="property_id" required @error('property_id') aria-invalid="true" @enderror>
                    <option value="">Choose one of your properties</option>
                    @foreach ($properties as $property)
                        <option value="{{ $property->id }}" @selected((string) old('property_id', $promotion->property_id ?? '') === (string) $property->id)>{{ $property->title }}</option>
                    @endforeach
                </select>
                @error('property_id')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="promotion-field" data-coupon-rule-field>
                <label for="promotion-type">Promotion rule <span class="required-marker" aria-hidden="true">*</span></label>
                <select id="promotion-type" name="promotion_type" required data-promotion-type @error('promotion_type') aria-invalid="true" @enderror>
                    <option value="general" @selected($selectedType === 'general')>General coupon</option>
                    <option value="weekly" @selected($selectedType === 'weekly')>Weekly stay</option>
                    <option value="monthly" @selected($selectedType === 'monthly')>Monthly stay</option>
                    <option value="early_bird" @selected($selectedType === 'early_bird')>Early booking</option>
                </select>
                @error('promotion_type')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </section>

        <section class="promotion-form-card" aria-labelledby="discount-rules-heading">
            <h2 id="discount-rules-heading">Discount rules</h2>

            <div class="promotion-field">
                <label for="discount-type">Discount type <span class="required-marker" aria-hidden="true">*</span></label>
                <select id="discount-type" name="discount_type" required @error('discount_type') aria-invalid="true" @enderror>
                    <option value="percentage" @selected(old('discount_type', $promotion->discount_type ?? 'percentage') === 'percentage')>Percentage</option>
                    <option value="fixed" @selected(old('discount_type', $promotion->discount_type ?? '') === 'fixed')>Fixed amount</option>
                </select>
                @error('discount_type')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="promotion-field">
                <label for="discount-value">Discount value <span class="required-marker" aria-hidden="true">*</span></label>
                <input id="discount-value" name="discount_value" type="number" value="{{ old('discount_value', $promotion->discount_value ?? '') }}" min="0.01" step="0.01" required @error('discount_value') aria-invalid="true" @enderror>
                @error('discount_value')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="promotion-field">
                <label for="minimum-nights">Minimum stay <span class="required-marker" aria-hidden="true">*</span></label>
                <input id="minimum-nights" name="minimum_nights" type="number" value="{{ old('minimum_nights', $promotion->minimum_nights ?? 1) }}" min="1" max="365" required data-minimum-nights data-weekly-minimum="{{ \App\Models\Promotion::WEEKLY_MINIMUM_NIGHTS }}" data-monthly-minimum="{{ \App\Models\Promotion::MONTHLY_MINIMUM_NIGHTS }}" @error('minimum_nights') aria-invalid="true" @enderror>
                <small data-minimum-stay-note hidden></small>
                @error('minimum_nights')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="promotion-field">
                <label for="minimum-subtotal">Minimum subtotal (৳) <span class="required-marker" aria-hidden="true">*</span></label>
                <input id="minimum-subtotal" name="minimum_subtotal" type="number" value="{{ old('minimum_subtotal', $promotion->minimum_subtotal ?? 0) }}" min="0" step="0.01" required @error('minimum_subtotal') aria-invalid="true" @enderror>
                @error('minimum_subtotal')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="promotion-field" data-advance-field>
                <label for="minimum-advance-days">Minimum advance notice <span class="required-marker" aria-hidden="true">*</span></label>
                <input id="minimum-advance-days" name="minimum_advance_days" type="number" value="{{ old('minimum_advance_days', $promotion->minimum_advance_days ?? '') }}" min="1" max="730" placeholder="Days before check-in" @error('minimum_advance_days') aria-invalid="true" @enderror>
                @error('minimum_advance_days')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </section>

        <section class="promotion-form-card" aria-labelledby="availability-heading">
            <h2 id="availability-heading">Availability and limits</h2>

            <div class="promotion-field">
                <label for="promotion-start">Starts <span class="required-marker" data-season-required-marker aria-hidden="true" hidden>*</span></label>
                <input id="promotion-start" name="starts_at" type="datetime-local" value="{{ old('starts_at', isset($promotion?->starts_at) ? $promotion->starts_at->format('Y-m-d\TH:i') : '') }}" data-period-field @error('starts_at') aria-invalid="true" @enderror>
                @error('starts_at')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="promotion-field">
                <label for="promotion-end">Ends <span class="required-marker" data-season-required-marker aria-hidden="true" hidden>*</span></label>
                <input id="promotion-end" name="ends_at" type="datetime-local" value="{{ old('ends_at', isset($promotion?->ends_at) ? $promotion->ends_at->format('Y-m-d\TH:i') : '') }}" data-period-field @error('ends_at') aria-invalid="true" @enderror>
                @error('ends_at')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <p class="promotion-season-period-note" data-season-period-note hidden></p>

            <div class="promotion-field-pair">
                <div class="promotion-field">
                    <label for="usage-limit">Total usage limit</label>
                    <input id="usage-limit" name="usage_limit" type="number" value="{{ old('usage_limit', $promotion->usage_limit ?? '') }}" min="1" placeholder="Unlimited" @error('usage_limit') aria-invalid="true" @enderror>
                    @error('usage_limit')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="promotion-field">
                    <label for="guest-limit">Per guest limit</label>
                    <input id="guest-limit" name="per_guest_limit" type="number" value="{{ old('per_guest_limit', $promotion->per_guest_limit ?? '') }}" min="1" placeholder="Unlimited" @error('per_guest_limit') aria-invalid="true" @enderror>
                    @error('per_guest_limit')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>

            @if ($editing)
                <div class="promotion-current-status">
                    <span>Current status</span>
                    <strong class="promotion-status promotion-status-{{ $promotion->derived_status }}">{{ ucfirst($promotion->derived_status) }}</strong>
                </div>
            @endif
        </section>
    </div>

    <div class="promotion-form-actions">
        <a class="promotion-secondary-button" href="{{ $editing ? route('promotions.show', $promotion) : route('promotions.index') }}">Cancel</a>
        <button class="promotion-secondary-button" type="submit" name="status" value="draft">Save as draft</button>
        <button class="button button-primary" type="submit" name="status" value="{{ $editing && $selectedStatus === 'paused' ? 'paused' : 'active' }}" data-primary-submit>{{ $editing ? 'Save promotion' : 'Activate promotion' }}</button>
    </div>
</form>

@push('scripts')
    <script src="{{ asset('js/promotions.js') }}" defer></script>
@endpush
