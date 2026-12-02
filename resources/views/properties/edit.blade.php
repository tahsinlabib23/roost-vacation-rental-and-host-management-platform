@extends('layouts.app')

@section('title', 'Edit '.$property->title)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/property-listings.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/property-listing.js') }}" defer></script>
@endpush

@section('content')
    <div class="dashboard-content listing-page">
        <header class="page-header">
            <div>
                <p class="eyebrow">Host workspace · {{ ucfirst($property->status) }} listing</p>
                <h1>Edit your place.</h1>
                <p class="page-intro">Update the details, room setup, amenities, and gallery for {{ $property->title }}.</p>
            </div>
            <a class="listing-back-link" href="{{ route('dashboard') }}">Back to dashboard</a>
        </header>

        @include('properties.partials.form')
    </div>
@endsection
