@extends('layouts.app')

@section('title', $property->title)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bookings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cancellations.css') }}">
    <link rel="stylesheet" href="{{ asset('css/property-detail.css') }}">
    <link rel="stylesheet" href="{{ asset('css/published-reviews.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/booking-form.js') }}" defer></script>
@endpush

@section('content')
    <div class="dashboard-content booking-page property-detail-page">
        <x-promotions.header :title="$property->title" :eyebrow="$property->location" :intro="'Hosted by '.$property->host->name.' · Up to '.$property->guest_capacity.' guests'" icon="home">
            <x-slot:meta>@if ($property->instant_book)<span class="status-pill">Instant Book</span>@endif</x-slot:meta>
            @if ($canBook)<a class="f15-back f15-places-back" href="{{ route('properties.index') }}"><span class="f15-back-arrow" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m10 6-6 6 6 6M4 12h16"/></svg></span><span>All places</span></a>@endif
        </x-promotions.header>

        <section class="property-host-contact" aria-label="Contact the host">
            <div><span>Host email</span><strong>{{ $property->host->email }}</strong></div>
            @if (auth()->user()->role === 'guest' && $property->status === 'published')
                <a class="button button-secondary" href="{{ route('messages.search', ['host_email' => $property->host->email]) }}">Message host →</a>
            @endif
        </section>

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

                @if ($property->status === 'published')
                    <div class="listing-review-panels" aria-label="Guest ratings">
                        @include('reviews.partials.target-score', ['label' => 'Property rating', 'score' => $propertyScore, 'target' => $property->title, 'url' => route('published-reviews.property', $property), 'linkLabel' => 'Read property reviews'])
                        @include('reviews.partials.target-score', ['label' => 'Host rating', 'score' => $hostScore, 'target' => $property->host->name, 'url' => route('published-reviews.host', $property->host), 'linkLabel' => 'Read host reviews'])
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
                @if (($property->minimum_nights ?? 1) > 1)
                    <p class="booking-note">Minimum stay: <strong>{{ $property->minimum_nights }} nights</strong></p>
                @endif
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
