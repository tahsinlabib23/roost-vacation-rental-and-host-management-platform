@extends('layouts.app')

@section('title', 'Cleaning crew')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bookings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/reservations.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cleaning.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/check-in.js') }}" defer></script>
@endpush

@section('content')
    <div class="dashboard-content booking-page">
        <header class="page-header">
            <div>
                <p class="eyebrow">Between stays</p>
                <h1>Cleaning crew</h1>
                <p class="page-intro">Contacts only you can see. They do not need a Roost account.</p>
            </div>
        </header>

        @include('cleaning.partials.tabs')

        @if (session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif

        <div class="booking-layout">
            <div class="table-shell">
                @if ($cleaners->isEmpty())
                    <div class="empty-state">
                        <h3>No cleaners yet.</h3>
                        <p>Add someone to assign them to your cleanings.</p>
                    </div>
                @else
                    <ul class="cleaning-crew">
                        @foreach ($cleaners as $cleaner)
                            <li>
                                <span class="avatar avatar-table" aria-hidden="true">{{ mb_substr($cleaner->name, 0, 1) }}</span>
                                <div class="cleaning-crew-copy">
                                    <p><strong>{{ $cleaner->name }}</strong> <span class="status-pill {{ $cleaner->is_active ? 'cleaning-scheduled' : 'cleaning-cancelled' }}">{{ $cleaner->is_active ? 'Active' : 'Inactive' }}</span></p>
                                    <p class="booking-note">{{ $cleaner->phone }}@if ($cleaner->email) · {{ $cleaner->email }}@endif</p>
                                    <p class="booking-note">
                                        @if ($cleaner->open_tasks_count)
                                            <a href="{{ route('host.cleaning.index', ['cleaner' => $cleaner->id]) }}">{{ $cleaner->open_tasks_count }} {{ str('cleaning')->plural($cleaner->open_tasks_count) }} to do</a>
                                        @else
                                            Nothing to do right now
                                        @endif
                                    </p>
                                    @if ($cleaner->notes)<p class="booking-prose booking-note">{{ $cleaner->notes }}</p>@endif
                                </div>
                                <div class="cleaning-crew-actions">
                                    <a class="promotion-secondary-button" href="{{ route('host.cleaners.edit', $cleaner) }}" aria-label="Edit {{ $cleaner->name }}">Edit</a>
                                    <form method="POST" action="{{ route('host.cleaners.update', $cleaner) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="is_active" value="{{ $cleaner->is_active ? 0 : 1 }}">
                                        <button class="promotion-secondary-button" type="submit" aria-label="{{ $cleaner->is_active ? 'Deactivate' : 'Activate' }} {{ $cleaner->name }}">{{ $cleaner->is_active ? 'Deactivate' : 'Activate' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('host.cleaners.destroy', $cleaner) }}" data-confirm="Delete {{ $cleaner->name }}? Their cleanings, including finished ones, will show no cleaner. Deactivate them instead to keep the history.">
                                        @csrf @method('DELETE')
                                        <button class="promotion-danger-button" type="submit" aria-label="Delete {{ $cleaner->name }}">Delete</button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <section class="booking-card" aria-labelledby="add-cleaner-heading">
                <h2 id="add-cleaner-heading">Add a cleaner</h2>
                <form class="booking-form" method="POST" action="{{ route('host.cleaners.store') }}">
                    @csrf
                    @include('cleaning.crew.form', ['cleaner' => null])
                    <div><button class="button button-primary" type="submit">Add to crew <span aria-hidden="true">→</span></button></div>
                </form>
            </section>
        </div>
    </div>
@endsection
