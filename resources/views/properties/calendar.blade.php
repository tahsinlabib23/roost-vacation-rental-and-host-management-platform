@extends('layouts.app')

@section('title', 'Availability & pricing')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/property-calendar.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/property-calendar.js') }}" defer></script>
@endpush

@section('content')
    <div class="calendar-page">
        <header class="page-header calendar-page-header">
            <div>
                <p class="eyebrow">Host workspace · Calendar</p>
                <h1>Availability &amp; pricing</h1>
                <p>{{ $property->title }} · Set open dates and nightly rates for this place.</p>
            </div>
            <a class="button button-secondary" href="{{ route('dashboard') }}#properties">Back to your places</a>
        </header>

        @if (session('status'))
            <div class="calendar-flash" role="status">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="calendar-errors" role="alert">
                <strong>Check the calendar update.</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="calendar-base-rate" aria-label="Base nightly price and minimum stay">
            <div>
                <span class="eyebrow">Default nightly rate</span>
                <strong>৳{{ number_format($baseNightlyRate, 2) }}</strong>
            </div>
            <div>
                <span class="eyebrow">Default minimum stay</span>
                <strong>{{ $baseMinimumNights }} {{ $baseMinimumNights === 1 ? 'night' : 'nights' }}</strong>
            </div>
            <form method="POST" action="{{ route('properties.calendar.minimum-stay', $property) }}" class="calendar-inline-min-stay">
                @csrf
                @method('PATCH')
                <label class="sr-only" for="base-minimum-nights">Default minimum stay nights</label>
                <input id="base-minimum-nights" type="number" name="minimum_nights" min="1" max="{{ config('booking.max_nights', 60) }}" value="{{ old('minimum_nights', $baseMinimumNights) }}" required>
                <button class="button button-secondary" type="submit">Update min stay</button>
            </form>
        </section>

        <section class="calendar-panel" aria-labelledby="calendar-month-title">
            <div class="calendar-month-heading">
                <a class="calendar-month-link" href="{{ route('properties.calendar.show', ['property' => $property, 'month' => $monthStart->subMonth()->format('Y-m')]) }}" aria-label="Previous month">← <span>Previous</span></a>
                <div>
                    <p class="eyebrow">Property calendar</p>
                    <h2 id="calendar-month-title">{{ $monthStart->format('F Y') }}</h2>
                </div>
                <a class="calendar-month-link" href="{{ route('properties.calendar.show', ['property' => $property, 'month' => $monthStart->addMonth()->format('Y-m')]) }}" aria-label="Next month"><span>Next</span> →</a>
            </div>

            <div class="calendar-weekdays" role="row">
                @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)
                    <span role="columnheader">{{ $weekday }}</span>
                @endforeach
            </div>

            <div class="calendar-grid" role="grid" aria-label="{{ $monthStart->format('F Y') }} availability">
                @foreach ($days as $day)
                    <article
                        class="calendar-day calendar-day-{{ $day['status'] }}{{ $day['in_month'] ? '' : ' is-outside-month' }}"
                        role="gridcell"
                        aria-label="{{ $day['date']->format('l, F j') }}: {{ $day['status_label'] }}, {{ $day['nightly_rate'] === 0.0 ? 'no price' : '৳'.number_format($day['nightly_rate'], 2).' per night' }}"
                    >
                        <div class="calendar-day-heading">
                            <span class="calendar-day-number">{{ $day['day_number'] }}</span>
                            @if ($day['has_rate_override'])
                                <span class="calendar-rate-marker" title="Custom nightly rate">Custom</span>
                            @endif
                        </div>
                        <strong class="calendar-day-rate">৳{{ number_format($day['nightly_rate'], 0) }}</strong>
                        @if ($day['has_min_nights_override'] || $day['minimum_nights'] > 1)
                            <span class="calendar-min-stay{{ $day['has_min_nights_override'] ? ' is-custom' : '' }}" title="Minimum stay rule">Min {{ $day['minimum_nights'] }}n</span>
                        @endif
                        <span class="calendar-day-status">{{ $day['status_label'] }}</span>
                        @if ($day['block_reason'] && $day['status'] === 'blocked')
                            <small class="calendar-block-reason">{{ $day['block_reason'] }}</small>
                        @endif
                    </article>
                @endforeach
            </div>

            <div class="calendar-legend" aria-label="Calendar legend">
                <span><i class="legend-dot is-available" aria-hidden="true"></i> Available</span>
                <span><i class="legend-dot is-blocked" aria-hidden="true"></i> Blocked by host</span>
                <span><i class="legend-dot is-booked" aria-hidden="true"></i> Reserved or requested</span>
                <span><i class="legend-dot is-past" aria-hidden="true"></i> Past date</span>
            </div>
        </section>

        <div class="calendar-tools">
            <section class="calendar-panel calendar-edit-panel" aria-labelledby="calendar-edit-title">
                <p class="eyebrow">Update a date range</p>
                <h2 id="calendar-edit-title">Set availability or a custom rate</h2>
                <p class="calendar-panel-intro">The end date is included. Dates with pending requests or confirmed stays remain unavailable to guests.</p>

                <form method="POST" action="{{ route('properties.calendar.update', $property) }}" class="calendar-form">
                    @csrf
                    @method('PATCH')

                    <div class="calendar-form-date-grid">
                        <label class="calendar-field">
                            <span>Start date</span>
                            <input type="date" name="start_date" min="{{ $today->format('Y-m-d') }}" value="{{ old('start_date', $today->format('Y-m-d')) }}" required>
                            @error('start_date')<small class="calendar-field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="calendar-field">
                            <span>End date <small>(inclusive)</small></span>
                            <input type="date" name="end_date" min="{{ $today->format('Y-m-d') }}" value="{{ old('end_date', $today->addDay()->format('Y-m-d')) }}" required>
                            @error('end_date')<small class="calendar-field-error">{{ $message }}</small>@enderror
                        </label>
                    </div>

                    <label class="calendar-field">
                        <span>Availability</span>
                        <select name="availability">
                            <option value="">Keep current availability</option>
                            <option value="available" @selected(old('availability') === 'available')>Open selected dates</option>
                            <option value="blocked" @selected(old('availability') === 'blocked')>Block selected dates</option>
                        </select>
                        @error('availability')<small class="calendar-field-error">{{ $message }}</small>@enderror
                    </label>

                    <label class="calendar-field">
                        <span>Custom nightly rate <small>(optional, ৳)</small></span>
                        <input type="number" name="nightly_rate" min="0.01" max="99999999.99" step="0.01" value="{{ old('nightly_rate') }}" placeholder="{{ number_format($baseNightlyRate, 2) }}">
                        @error('nightly_rate')<small class="calendar-field-error">{{ $message }}</small>@enderror
                    </label>

                    <label class="calendar-check-field">
                        <input type="checkbox" name="clear_nightly_rate" value="1" @checked(old('clear_nightly_rate'))>
                        <span>Remove any custom rate for these dates</span>
                    </label>

                    <label class="calendar-field">
                        <span>Custom minimum stay <small>(optional, nights)</small></span>
                        <input type="number" name="minimum_nights" min="1" max="{{ config('booking.max_nights', 60) }}" step="1" value="{{ old('minimum_nights') }}" placeholder="{{ $baseMinimumNights }}">
                        @error('minimum_nights')<small class="calendar-field-error">{{ $message }}</small>@enderror
                    </label>

                    <label class="calendar-check-field">
                        <input type="checkbox" name="clear_minimum_nights" value="1" @checked(old('clear_minimum_nights'))>
                        <span>Remove any custom minimum stay for these dates</span>
                    </label>

                    <label class="calendar-field">
                        <span>Block note <small>(optional)</small></span>
                        <input type="text" name="block_reason" maxlength="180" value="{{ old('block_reason') }}" placeholder="For example, owner stay">
                    </label>

                    <button class="button button-primary calendar-submit" type="submit">Save calendar changes <span aria-hidden="true">→</span></button>
                </form>
            </section>

            <section class="calendar-panel calendar-quote-panel" aria-labelledby="calendar-quote-title">
                <p class="eyebrow">Live price check</p>
                <h2 id="calendar-quote-title">Check a stay</h2>
                <p class="calendar-panel-intro">See the current date-by-date price and whether the nights can be booked.</p>

                <form class="calendar-form" data-calendar-quote data-quote-url="{{ route('properties.calendar.quote', $property) }}">
                    <label class="calendar-field">
                        <span>Check-in</span>
                        <input type="date" name="check_in" min="{{ $today->format('Y-m-d') }}" required>
                    </label>
                    <label class="calendar-field">
                        <span>Check-out</span>
                        <input type="date" name="check_out" min="{{ $today->addDay()->format('Y-m-d') }}" required>
                    </label>
                    <button class="button button-secondary calendar-submit" type="submit">Check availability &amp; price</button>
                </form>

                <div class="calendar-quote-output" data-calendar-quote-output role="status" aria-live="polite">
                    <p>Choose your dates to see nightly prices and availability.</p>
                </div>
            </section>
        </div>
    </div>
@endsection
