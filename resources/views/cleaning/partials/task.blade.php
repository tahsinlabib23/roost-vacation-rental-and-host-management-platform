@php($editing = (int) old('editing') === $task->id)
<article class="booking-card cleaning-task{{ $task->is_open && $task->is_same_day_turnover ? ' is-same-day' : '' }}" id="cleaning-{{ $task->id }}" aria-labelledby="cleaning-title-{{ $task->id }}">
    <div class="cleaning-task-heading">
        <div>
            <h3 id="cleaning-title-{{ $task->id }}">{{ $task->property->title }}</h3>
            <p class="booking-note">After <a href="{{ route('host.reservations.show', $task->booking) }}">{{ $task->booking->guest->name }}’s stay</a></p>
        </div>
        <div class="cleaning-badges">
            @if ($task->is_same_day_turnover && ! $task->is_open)<span class="status-pill cleaning-same-day">Same-day turnover</span>@endif
            @if ($task->is_overdue)<span class="status-pill cleaning-overdue">Overdue</span>@endif
            <span class="status-pill cleaning-{{ $task->status }}">{{ $task->status_label }}</span>
        </div>
    </div>

    @if ($task->is_open && $task->is_same_day_turnover)
        @include('cleaning.partials.turnover')
    @else
        <p class="cleaning-window">{{ $task->window_label }}</p>
    @endif

    @if ($task->completed_at)
        <p class="booking-note">Started {{ $task->started_at->format('M j, g:i A') }} · Finished {{ $task->completed_at->format('M j, g:i A') }}</p>
    @elseif ($task->started_at)
        <p class="booking-note">Started {{ $task->started_at->format('M j, g:i A') }}</p>
    @endif
    @if ($task->notes)<p class="booking-prose cleaning-notes">{{ $task->notes }}</p>@endif

    @if ($task->status !== 'cancelled')
        <div class="cleaning-controls">
            <form class="cleaning-assign" method="POST" action="{{ route('host.cleaning.update', $task) }}">
                @csrf @method('PATCH')
                <label for="cleaner-{{ $task->id }}">Cleaner</label>
                <select id="cleaner-{{ $task->id }}" name="cleaner_id">
                    <option value="">Not assigned</option>
                    @foreach ($cleaners as $cleaner)
                        @if ($cleaner->is_active || $cleaner->id === $task->cleaner_id)
                            <option value="{{ $cleaner->id }}" @selected($cleaner->id === $task->cleaner_id)>{{ $cleaner->name }}{{ $cleaner->is_active ? '' : ' (inactive)' }}</option>
                        @endif
                    @endforeach
                </select>
                <button class="promotion-secondary-button" type="submit" aria-label="Save cleaner for {{ $task->property->title }}, {{ $task->scheduled_date->format('M j') }}">Save</button>
                @if ($task->cleaner)<a class="booking-link" href="tel:{{ preg_replace('/[^0-9+]/', '', $task->cleaner->phone) }}">{{ $task->cleaner->phone }}</a>@endif
            </form>

            @if ($task->can_start)
                <form method="POST" action="{{ route('host.cleaning.update', $task) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="in_progress">
                    <button class="button button-primary" type="submit">Start cleaning <span aria-hidden="true">→</span></button>
                </form>
            @elseif ($task->status === 'in_progress')
                <form method="POST" action="{{ route('host.cleaning.update', $task) }}" data-confirm="Mark this cleaning as completed? This cannot be undone.">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="completed">
                    <button class="button button-primary" type="submit">Mark completed <span aria-hidden="true">→</span></button>
                </form>
            @elseif ($task->status === 'scheduled')
                <p class="booking-note">Can start on {{ $task->scheduled_date->format('M j') }}</p>
            @endif
        </div>

        <details class="cleaning-details" @if ($editing) open @endif>
            <summary>{{ $task->is_open ? 'Change times or notes' : ($task->notes ? 'Edit notes' : 'Add notes') }}</summary>
            <form class="booking-form" method="POST" action="{{ route('host.cleaning.update', $task) }}">
                @csrf @method('PATCH')
                <input type="hidden" name="editing" value="{{ $task->id }}">
                @if ($task->is_open)
                    <div class="booking-field-pair">
                        <div class="booking-field">
                            <label for="start-{{ $task->id }}">From</label>
                            <input id="start-{{ $task->id }}" name="window_start" type="time" value="{{ $editing ? old('window_start') : $task->window_start->format('H:i') }}" @if ($editing && $errors->has('window_start')) aria-invalid="true" @endif>
                        </div>
                        <div class="booking-field">
                            <label for="end-{{ $task->id }}">Until</label>
                            <input id="end-{{ $task->id }}" name="window_end" type="time" value="{{ $editing ? old('window_end') : $task->window_end->format('H:i') }}" @if ($editing && $errors->has('window_end')) aria-invalid="true" @endif>
                        </div>
                    </div>
                    <p class="booking-note">{{ $task->has_custom_window ? 'You chose these times.' : 'These times come from the check-in guide.' }} Clear both to use the automatic times.</p>
                @endif
                <div class="booking-field">
                    <label for="notes-{{ $task->id }}">Turnover notes <span>(optional)</span></label>
                    <textarea id="notes-{{ $task->id }}" name="notes" rows="3" maxlength="2000" placeholder="Linen, supplies, or anything to check">{{ $editing ? old('notes') : $task->notes }}</textarea>
                </div>
                <div><button class="promotion-secondary-button" type="submit">Save changes</button></div>
            </form>
        </details>
    @endif
</article>
