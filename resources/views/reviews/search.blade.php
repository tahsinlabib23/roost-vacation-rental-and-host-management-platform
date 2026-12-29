@extends('layouts.app')
@section('title', 'Explore reviews')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/reviews.css') }}">
    <link rel="stylesheet" href="{{ asset('css/published-reviews.css') }}">
    <link rel="stylesheet" href="{{ asset('css/review-search.css') }}">
    <link rel="stylesheet" href="{{ asset('css/review-reader.css') }}">
@endpush
@section('content')
<div class="dashboard-content published-review-page review-reader review-explorer">
    <header class="published-review-header"><div><p class="eyebrow">Experiences shared</p><h1>Explore reviews</h1><p class="published-review-subtitle">Find ratings and feedback about a place, host or guest.</p></div><a class="published-review-back" href="{{ route('reviews.index') }}">← My reviews</a></header>
    <div class="reader-search-heading"><h2>Find feedback</h2><p>Choose who or what you want to learn about.</p></div>
    <form method="GET" action="{{ route('reviews.search') }}" class="review-explorer-form">
        <div><label for="review-target-type">Looking for</label><select id="review-target-type" name="type">@foreach (['all'=>'All targets', 'property'=>'Places', 'host'=>'Hosts', 'guest'=>'Guests'] as $value=>$label)<option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>@endforeach</select></div>
        <div class="review-explorer-input"><label for="review-target-query">Place name or full email</label><input type="search" id="review-target-query" name="q" value="{{ $search }}" maxlength="150" placeholder="e.g. Maya Garden Cottage or host@example.com" aria-describedby="review-search-help"><p id="review-search-help">Use a place name, or the full email address of a host or guest. Ratings shown are feedback they received.</p></div>
        <div class="review-explorer-buttons"><button class="button button-primary" type="submit">Search reviews</button><a class="published-review-back" href="{{ route('reviews.search') }}">Clear</a></div>
    </form>
    @if ($search === '')
        <div class="published-review-empty"><strong>Discover experiences from completed stays</strong><p>Enter a property name or an exact host or guest email above to see their rating and published comments.</p><div class="reader-search-guide"><span><strong>Places</strong>Search by property name</span><span><strong>Hosts</strong>Use the host’s full email</span><span><strong>Guests</strong>Use the guest’s full email</span></div></div>
    @else
        <div class="published-review-list-heading"><div><p class="eyebrow">Matching feedback</p><h2>Search results</h2><p class="reader-query">For “{{ $search }}”</p></div><span>{{ $results->total() }} {{ str('match')->plural($results->total()) }}</span></div>
        <div class="review-explorer-results">
        @forelse ($results as $result)
            <a class="listing-review-panel" href="{{ $result['url'] }}"><span class="cancellation-badge review-explorer-kind">{{ ucfirst($result['kind']) }}</span><h3>{{ $result['name'] }}</h3><p>{{ $result['description'] }}</p><span class="listing-review-panel-score"><strong>{{ $result['count'] ? number_format($result['average'], 1) : '—' }} <small>/ 5</small></strong><span aria-hidden="true">★</span></span><small>{{ $result['count'] ? $result['count'].' '.str('review')->plural($result['count']).' received' : 'No reviews yet' }}</small><span class="listing-review-panel-link">Read ratings &amp; comments <span aria-hidden="true">→</span></span></a>
        @empty
            <div class="published-review-empty"><strong>No matching {{ $type === 'all' ? 'places or users' : ($type === 'property' ? 'places' : $type.'s') }}</strong><p>Check the full email address or try another property name. You can also clear the target filter.</p></div>
        @endforelse
        </div>
        {{ $results->withQueryString()->links('reviews.partials.pagination') }}
    @endif
</div>
@endsection
