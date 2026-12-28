@extends('layouts.app')

@section('title', $property->title)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bookings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cancellations.css') }}">
    <link rel="stylesheet" href="{{ asset('css/property-detail.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/booking-form.js') }}" defer></script>
@endpush

@section('content')
    <div class="dashboard-content booking-page property-detail-page">
        @if ($canBook)<a class="booking-back" href="{{ route('properties.index') }}">← All places</a>@endif
        <header class="page-header">
            <div>
                <p class="eyebrow">{{ $property->location }}</p>
                <h1>{{ $property->title }}</h1>
                <p class="page-intro">Hosted by {{ $property->host->name }} · Up to {{ $property->guest_capacity }} guests</p>
            </div>
            @if ($property->instant_book)<span class="status-pill">Instant Book</span>@endif
        </header>

        <div class="booking-layout">
            <div>
                <div class="property-art booking-cover">
                    @include('bookings.partials.property-art', ['property' => $property])
                </div>
                @if ($property->photos->count() > 1)
                    <div class="booking-gallery">
                        @foreach ($property->photos->skip(1) as $photo)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('property_photos')->url($photo->path) }}" alt="{{ $photo->alt_text ?? '' }}" loading="lazy">
                        @endforeach
                    </div>
                @endif

                @if ($property->description)
                    <section class="booking-card">
                        <h2>About this place</h2>
                        <p class="booking-prose">{{ $property->description }}</p>
                    </section>
                @endif

                <section class="booking-card" id="property-cancellation-policy">
                    <p class="eyebrow">Know before you book</p><h2>Cancellation policy</h2>
                    @include('cancellations.partials.policy', ['isListing' => true])
                </section>

                @if ($property->rooms->isNotEmpty())
                    <section class="booking-card">
                        <h2>Rooms and beds</h2>
                        <dl class="booking-facts">
                            @foreach ($property->rooms as $room)
                                <div>
                                    <dt>{{ $room->name }}</dt>
                                    <dd>{{ $room->beds->map(fn ($bed) => $bed->quantity.' × '.(config('property_setup.bed_types')[$bed->bed_type] ?? $bed->bed_type))->join(', ') }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endif

                @if ($property->amenities->isNotEmpty())
                    <section class="booking-card">
                        <h2>Amenities</h2>
                        <ul class="booking-amenities">
                            @foreach ($property->amenities as $amenity)<li>{{ $amenity->name }}</li>@endforeach
                        </ul>
                    </section>
                @endif
            </div>

            <aside class="booking-card booking-panel" aria-labelledby="booking-heading">
                <p class="booking-rate"><strong>৳{{ number_format((float) $property->nightly_rate) }}</strong> per night</p>
                @if ($canBook)
                    @include('bookings.partials.form')
                @else
                    <h2 id="booking-heading">Guest view</h2>
                    <p class="booking-note">This is how your place looks to guests. Only guest accounts can book.</p>
                @endif
            </aside>
        </div>
    </div>
@endsection
