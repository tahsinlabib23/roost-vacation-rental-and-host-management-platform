@extends('layouts.app')

@section('title', 'Cleaning')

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
                <h1>Cleaning</h1>
                <p class="page-intro">Every confirmed stay gets a cleaning on its check-out date.</p>
            </div>
        </header>

        @include('cleaning.partials.tabs')

        @if (session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="booking-errors reservation-error" data-error-summary tabindex="-1" role="alert">
                @foreach (array_unique($errors->all()) as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <section class="stats-grid reservation-stats" aria-label="Cleaning summary">
            @foreach ([
                ['Upcoming turnovers', $stats['upcoming'], 'Scheduled or in progress', 'green'],
                ['Same-day turnovers', $stats['same_day'], 'Next guest arrives that day', 'amber'],
                ['Unassigned', $stats['unassigned'], 'Still need a cleaner', 'blue'],
                ['Completed', $stats['completed'], 'All time', 'plain'],
            ] as [$label, $value, $note, $tone])
                <article class="stat-card stat-{{ $tone }}">
                    <span class="stat-label">{{ $label }}</span>
                    <strong class="stat-value">{{ number_format($value) }}</strong>
                    <span class="stat-note">{{ $note }}</span>
                </article>
            @endforeach
        </section>

        @if ($filters['booking'])
            <p class="booking-note cleaning-single">Showing the cleaning for reservation #{{ $filters['booking'] }}. <a href="{{ route('host.cleaning.index') }}">Show the full schedule</a></p>
        @else
            <div class="reservation-filters">
                <nav class="reservation-tabs" aria-label="Filter by status">
                    @foreach (['open' => 'To do', 'scheduled' => 'Scheduled', 'in_progress' => 'In progress', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'all' => 'All'] as $option => $label)
                        <a href="{{ route('host.cleaning.index', array_filter([...$filters, 'status' => $option])) }}" @if ($filters['status'] === $option) aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
                <form class="reservation-property-filter" method="GET" action="{{ route('host.cleaning.index') }}">
                    <input type="hidden" name="status" value="{{ $filters['status'] }}">
                    <label for="cleaning-property">Place</label>
                    <select id="cleaning-property" name="property">
                        <option value="">All places</option>
                        @foreach ($properties as $property)
                            <option value="{{ $property->id }}" @selected($filters['property'] === $property->id)>{{ $property->title }}</option>
                        @endforeach
                    </select>
                    <label for="cleaning-cleaner">Cleaner</label>
                    <select id="cleaning-cleaner" name="cleaner">
                        <option value="">Anyone</option>
                        <option value="unassigned" @selected($filters['cleaner'] === 'unassigned')>Not assigned</option>
                        @foreach ($cleaners as $cleaner)
                            <option value="{{ $cleaner->id }}" @selected($filters['cleaner'] === (string) $cleaner->id)>{{ $cleaner->name }}</option>
                        @endforeach
                    </select>
                    <button class="promotion-secondary-button" type="submit">Apply</button>
                </form>
            </div>
        @endif

        @forelse ($tasks->groupBy(fn ($task) => $task->scheduled_date->toDateString()) as $dayTasks)
            @php($date = $dayTasks->first()->scheduled_date)
            <section class="cleaning-day">
                <h2>{{ $date->isToday() ? 'Today, ' : ($date->isTomorrow() ? 'Tomorrow, ' : '') }}{{ $date->format($date->isCurrentYear() ? 'l, M j' : 'l, M j, Y') }}</h2>
                <div class="cleaning-list">
                    @foreach ($dayTasks as $task)
                        @include('cleaning.partials.task')
                    @endforeach
                </div>
            </section>
        @empty
            <div class="table-shell">
                <div class="empty-state">
                    <h3>No cleanings here.</h3>
                    <p>{{ $filters['status'] === 'open' && ! $filters['property'] && ! $filters['cleaner'] ? 'A cleaning appears here when a stay is confirmed.' : 'Try another status, place or cleaner.' }}</p>
                </div>
            </div>
        @endforelse
        {{ $tasks->links('bookings.partials.pagination') }}
    </div>
@endsection
