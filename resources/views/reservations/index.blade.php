@extends('layouts.app')

@section('title', 'Reservations')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bookings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/reservations.css') }}">
@endpush

@section('content')
    <div class="dashboard-content booking-page">
        <header class="page-header">
            <div>
                <p class="eyebrow">Keep things moving</p>
                <h1>Reservations</h1>
                <p class="page-intro">Answer requests and follow every stay across your places.</p>
            </div>
        </header>

        <section class="stats-grid reservation-stats" aria-label="Reservation summary">
            @foreach ([
                ['Pending requests', $stats['pending'], 'Waiting for your answer', 'amber'],
                ['Confirmed upcoming', $stats['upcoming'], 'Stays still to come', 'green'],
                ['Ready to complete', $stats['to_complete'], 'Check-out date reached', 'blue'],
                ['Completed stays', $stats['completed'], 'All time', 'plain'],
            ] as [$label, $value, $note, $tone])
                <article class="stat-card stat-{{ $tone }}">
                    <span class="stat-label">{{ $label }}</span>
                    <strong class="stat-value">{{ number_format($value) }}</strong>
                    <span class="stat-note">{{ $note }}</span>
                </article>
            @endforeach
        </section>

        <div class="reservation-filters">
            <nav class="reservation-tabs" aria-label="Filter by status">
                @foreach (['all', ...\App\Models\Booking::STATUSES] as $option)
                    <a href="{{ route('host.reservations.index', array_filter(['status' => $option, 'property' => $propertyId])) }}" @if ($status === $option) aria-current="true" @endif>{{ ucfirst($option) }}</a>
                @endforeach
            </nav>
            <form class="reservation-property-filter" method="GET" action="{{ route('host.reservations.index') }}">
                <input type="hidden" name="status" value="{{ $status }}">
                <label for="reservation-property">Place</label>
                <select id="reservation-property" name="property">
                    <option value="">All places</option>
                    @foreach ($properties as $property)
                        <option value="{{ $property->id }}" @selected($propertyId === $property->id)>{{ $property->title }}</option>
                    @endforeach
                </select>
                <button class="promotion-secondary-button" type="submit">Apply</button>
            </form>
        </div>

        <div class="table-shell">
            @if ($reservations->isEmpty())
                <div class="empty-state">
                    <h3>No reservations here.</h3>
                    <p>{{ $status === 'all' && ! $propertyId ? 'Requests and bookings from guests will appear here.' : 'Try another status or place.' }}</p>
                </div>
            @else
                <div class="table-scroll">
                    <table class="reservation-table">
                        <thead>
                            <tr><th scope="col">Guest</th><th scope="col">Place</th><th scope="col">Dates</th><th scope="col">Total</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Details</span></th></tr>
                        </thead>
                        <tbody>
                            @foreach ($reservations as $booking)
                                <tr>
                                    <td data-label="Guest">
                                        <div class="person-cell">
                                            <span class="avatar avatar-table" aria-hidden="true">{{ mb_substr($booking->guest->name, 0, 1) }}</span>
                                            <span><strong>{{ $booking->guest->name }}</strong><small>{{ $booking->guest_count }} {{ str('guest')->plural($booking->guest_count) }}</small></span>
                                        </div>
                                    </td>
                                    <td data-label="Place" class="property-cell">{{ $booking->property->title }}</td>
                                    <td data-label="Dates"><span class="date-range">{{ $booking->check_in->format('M j') }} <span aria-hidden="true">–</span> {{ $booking->check_out->format('M j, Y') }}</span></td>
                                    <td data-label="Total" class="amount-cell">৳{{ number_format((float) $booking->total_amount) }}</td>
                                    <td data-label="Status">
                                        <span class="status-pill status-{{ $booking->status }}">{{ ucfirst($booking->status) }}</span>
                                        @if ($booking->awaits_answer && $booking->expires_at)<small class="reservation-deadline">Answer by {{ $booking->expires_at->format('M j, g:i A') }}</small>@endif
                                    </td>
                                    <td data-label="Details"><a class="booking-link" href="{{ route('host.reservations.show', $booking) }}" aria-label="{{ $booking->awaits_answer ? 'Review' : 'View' }} reservation for {{ $booking->guest->name }}">{{ $booking->awaits_answer ? 'Review' : 'View' }} <span aria-hidden="true">→</span></a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        {{ $reservations->links('bookings.partials.pagination') }}
    </div>
@endsection
