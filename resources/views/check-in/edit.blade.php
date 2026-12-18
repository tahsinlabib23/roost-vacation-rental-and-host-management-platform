@extends('layouts.app')

@section('title', 'Check-in guide for '.$property->title)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bookings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/check-in.css') }}">
@endpush

@section('content')
    <div class="dashboard-content booking-page check-in-editor">
        <a class="booking-back" href="{{ route('dashboard') }}#properties">← My places</a>
        <header class="page-header">
            <div>
                <p class="eyebrow">Check-in guide</p>
                <h1>{{ $property->title }}</h1>
                <p class="page-intro">Guests see this once their stay is confirmed.</p>
            </div>
        </header>

        @if (session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="booking-errors check-in-errors" data-error-summary tabindex="-1" role="alert">
                <strong>Please check the guide.</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form class="booking-card booking-form" method="POST" action="{{ route('properties.check-in-guide.update', $property) }}">
            @csrf @method('PUT')
            <div class="booking-field-pair">
                <div class="booking-field">
                    <label for="guide-check-in">Check-in from</label>
                    <input id="guide-check-in" name="check_in_time" type="time" required value="{{ old('check_in_time', $property->checkInAt(today())->format('H:i')) }}" @error('check_in_time') aria-invalid="true" @enderror>
                </div>
                <div class="booking-field">
                    <label for="guide-check-out">Check-out by</label>
                    <input id="guide-check-out" name="check_out_time" type="time" required value="{{ old('check_out_time', $property->checkOutAt(today())->format('H:i')) }}" @error('check_out_time') aria-invalid="true" @enderror>
                </div>
            </div>
            <p class="booking-note">Changing the times also updates the access codes and cleaning times of current and upcoming stays.</p>

            <div class="booking-field">
                <label for="guide-arrival">Arrival instructions <span>(optional)</span></label>
                <textarea id="guide-arrival" name="arrival_instructions" rows="5" maxlength="3000" placeholder="How to find the place, where to park, how the keypad works" @error('arrival_instructions') aria-invalid="true" @enderror>{{ old('arrival_instructions', $guide?->arrival_instructions) }}</textarea>
            </div>
            <div class="booking-field-pair">
                <div class="booking-field">
                    <label for="guide-wifi-name">Wi-Fi name <span>(optional)</span></label>
                    <input id="guide-wifi-name" name="wifi_name" type="text" maxlength="64" autocomplete="off" value="{{ old('wifi_name', $guide?->wifi_name) }}" @error('wifi_name') aria-invalid="true" @enderror>
                </div>
                <div class="booking-field">
                    <label for="guide-wifi-password">Wi-Fi password <span>(optional)</span></label>
                    <input id="guide-wifi-password" name="wifi_password" type="text" maxlength="128" autocomplete="off" autocapitalize="off" spellcheck="false" value="{{ $guide?->wifi_password }}" @error('wifi_password') aria-invalid="true" @enderror>
                </div>
            </div>
            <div class="booking-field">
                <label for="guide-rules">House rules <span>(optional)</span></label>
                <textarea id="guide-rules" name="house_rules" rows="5" maxlength="3000" @error('house_rules') aria-invalid="true" @enderror>{{ old('house_rules', $guide?->house_rules) }}</textarea>
            </div>
            <div class="booking-field">
                <label for="guide-departure">Departure steps <span>(optional)</span></label>
                <textarea id="guide-departure" name="departure_instructions" rows="5" maxlength="3000" placeholder="What to do before leaving, one step per line" @error('departure_instructions') aria-invalid="true" @enderror>{{ old('departure_instructions', $guide?->departure_instructions) }}</textarea>
            </div>
            <div><button class="button button-primary" type="submit">Save guide <span aria-hidden="true">→</span></button></div>
        </form>
    </div>
@endsection
