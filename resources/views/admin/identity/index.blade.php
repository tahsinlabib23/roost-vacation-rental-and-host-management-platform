@extends('layouts.app')

@section('title', 'Identity requests')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/verification.css') }}">
@endpush

@section('content')
    <div class="dashboard-content verification-overview">
        <header class="page-header"><div><p class="eyebrow">Administrator workspace · Identity verification</p><h1>Identity requests.</h1><p class="page-intro">Review submitted documents and record a clear decision.</p></div></header>
        <section class="identity-review-stats" aria-label="Identity request totals">
            @foreach ($counts as $status => $count)
                <a href="{{ route('admin.identity.index', ['status' => $status]) }}" class="identity-panel"><span>{{ ucfirst($status) }}</span><strong>{{ $count }}</strong></a>
            @endforeach
        </section>
        <section class="identity-panel">
            <form class="identity-review-filters" method="GET" action="{{ route('admin.identity.index') }}">
                <div class="field"><label for="identity-search">Search applicants</label><input id="identity-search" name="q" type="search" maxlength="150" value="{{ $search }}" placeholder="Name, legal name, or email"></div>
                <div class="field"><label for="identity-status">Status</label><select id="identity-status" name="status">@foreach (['pending' => 'Pending review', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All submissions'] as $value => $label)<option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>@endforeach</select></div>
                <button class="button button-primary" type="submit">Search</button><a href="{{ route('admin.identity.index') }}">Clear</a>
            </form>
            @if ($errors->any())<div class="error-summary" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        </section>
        <section class="identity-panel" aria-labelledby="identity-request-list-heading">
            <h2 id="identity-request-list-heading">{{ $selectedStatus === 'all' ? 'All submissions' : ucfirst($selectedStatus).' submissions' }}</h2>
            <p>{{ $submissions->total() }} {{ $submissions->total() === 1 ? 'request' : 'requests' }} {{ $search !== '' ? 'found for “'.$search.'”.' : 'found.' }}</p>
            @forelse ($submissions as $submission)
                <article class="identity-history-item identity-request-row">
                    <div class="identity-request-copy"><h3>{{ $submission->legal_name }}</h3><p>{{ $submission->user->name }} · {{ $submission->user->email }} · {{ ucfirst($submission->user->role) }}</p><p>{{ $submission->document_type_label }} · Submitted {{ $submission->submitted_at->format('M j, Y, g:i A') }}</p></div>
                    <span class="verification-status">{{ $submission->status_label }}</span>
                    <a class="button button-secondary" href="{{ route('admin.identity.show', $submission) }}">{{ $submission->status === 'pending' ? 'Review request' : 'View decision' }}</a>
                </article>
            @empty
                <p>No identity submissions match these filters.</p>
            @endforelse
            @if ($submissions->hasPages())
                <nav class="identity-history-pages" aria-label="Identity requests pages"><span>Showing {{ $submissions->firstItem() }}–{{ $submissions->lastItem() }} of {{ $submissions->total() }}</span><div>@if (! $submissions->onFirstPage())<a class="button button-secondary" href="{{ $submissions->previousPageUrl() }}">Previous</a>@endif @if ($submissions->hasMorePages())<a class="button button-secondary" href="{{ $submissions->nextPageUrl() }}">Next</a>@endif</div></nav>
            @endif
        </section>
    </div>
@endsection
