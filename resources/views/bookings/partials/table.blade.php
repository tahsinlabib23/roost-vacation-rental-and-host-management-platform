<div class="table-shell">
    <div class="table-scroll">
        <table class="reservation-table">
            <thead>
                <tr><th scope="col">Place</th><th scope="col">Dates</th><th scope="col">Total</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Details</span></th></tr>
            </thead>
            <tbody>
                @foreach ($bookings as $booking)
                    <tr>
                        <td data-label="Place">
                            <div class="person-cell">
                                <span class="avatar avatar-table" aria-hidden="true">{{ mb_substr($booking->property->title, 0, 1) }}</span>
                                <span><strong>{{ $booking->property->title }}</strong><small>{{ $booking->property->location }}</small></span>
                            </div>
                        </td>
                        <td data-label="Dates"><span class="date-range">{{ $booking->check_in->format('M j') }} <span aria-hidden="true">–</span> {{ $booking->check_out->format('M j, Y') }}</span></td>
                        <td data-label="Total" class="amount-cell">৳{{ number_format((float) $booking->total_amount) }}</td>
                        <td data-label="Status"><span class="status-pill status-{{ $booking->status }}">{{ ucfirst($booking->status) }}</span></td>
                        <td data-label="Details"><a class="booking-link" href="{{ route('bookings.show', $booking) }}" aria-label="View stay at {{ $booking->property->title }}">View <span aria-hidden="true">→</span></a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
