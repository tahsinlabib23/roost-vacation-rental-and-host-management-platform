@if (in_array($booking->status, ['confirmed', 'completed'], true))
    @php($task = $booking->cleaningTask?->setRelation('property', $booking->property))
    <section class="booking-card" aria-labelledby="turnover-heading">
        <div class="cleaning-task-heading">
            <h2 id="turnover-heading">Turnover &amp; cleaning</h2>
            @if ($task)<span class="status-pill cleaning-{{ $task->status }}">{{ $task->status_label }}</span>@endif
        </div>
        @if ($task)
            @if ($task->is_open && $task->is_same_day_turnover)@include('cleaning.partials.turnover')@endif
            <dl class="booking-facts">
                <div><dt>Date</dt><dd>{{ $task->scheduled_date->format('l, M j, Y') }}</dd></div>
                <div><dt>Time</dt><dd>{{ $task->window_label }}</dd></div>
                <div><dt>Same-day turnover</dt><dd>{{ $task->is_same_day_turnover ? 'Yes' : 'No' }}</dd></div>
                <div><dt>Cleaner</dt><dd>{{ $task->cleaner?->name ?? 'Not assigned' }}</dd></div>
            </dl>
            <a class="booking-link" href="{{ route('host.cleaning.index', ['booking' => $booking->id]) }}">Manage cleaning <span aria-hidden="true">→</span></a>
        @else
            <p class="booking-note">No cleaning was scheduled for this stay.</p>
        @endif
    </section>
@endif
