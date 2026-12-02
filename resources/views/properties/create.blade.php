@extends('layouts.app')

@section('title', 'Create a listing')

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
                <p class="eyebrow">Host workspace · New place</p>
                <h1>Build your listing.</h1>
                <p class="page-intro">Add the details guests need, one thoughtful step at a time.</p>
            </div>
            <a class="listing-back-link" href="{{ route('dashboard') }}">Back to dashboard</a>
        </header>

        @include('properties.partials.form')
    </div>
@endsection
