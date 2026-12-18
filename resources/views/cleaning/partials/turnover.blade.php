{{-- The tight gap between two stays on the same day. --}}
<div class="cleaning-turnover">
    <strong>Same-day turnover</strong>
    @if ($task->has_cleaning_time)
        <span class="cleaning-turnover-window">{{ $task->window_label }}</span>
    @else
        <span>There is no time to clean: check-out and check-in are both at {{ $task->window_start->format('g:i A') }}. Change them in the <a href="{{ route('properties.check-in-guide.edit', $task->property_id) }}">check-in guide</a>.</span>
    @endif
    @if ($task->nextBooking)
        <span>{{ $task->nextBooking->guest->name }} arrives from {{ $task->property->checkInAt($task->scheduled_date)->format('g:i A') }} with {{ $task->nextBooking->guest_count }} {{ str('guest')->plural($task->nextBooking->guest_count) }}. <a href="{{ route('host.reservations.show', $task->nextBooking) }}">View their reservation</a></span>
    @endif
</div>
