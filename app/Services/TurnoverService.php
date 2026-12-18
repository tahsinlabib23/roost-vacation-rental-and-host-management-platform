<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\CleaningTask;
use App\Models\Property;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Plans the cleaning after every confirmed stay and tracks it until it is done.
 */
class TurnoverService
{
    /** Stays that really happen. A completed one can still be waiting for its cleaning. */
    private const REAL_STAYS = [Booking::STATUS_CONFIRMED, Booking::STATUS_COMPLETED];

    private const NEXT_STATUS = [
        CleaningTask::STATUS_SCHEDULED => CleaningTask::STATUS_IN_PROGRESS,
        CleaningTask::STATUS_IN_PROGRESS => CleaningTask::STATUS_COMPLETED,
    ];

    /**
     * @param  array{status: string, property: int|null, cleaner: string|null, booking: int|null}  $filters
     * @return array{tasks: LengthAwarePaginator, stats: array<string, int>}
     */
    public function scheduleFor(User $host, array $filters): array
    {
        $all = CleaningTask::query()->forHost($host);
        $open = (clone $all)->open();
        $status = $filters['status'];
        $cleaner = $filters['cleaner'];

        return [
            'tasks' => (clone $all)
                ->with(['property', 'cleaner', 'booking.guest', 'nextBooking.guest'])
                ->when($status === 'open', fn (Builder $query) => $query->open())
                ->when(! in_array($status, ['open', 'all'], true), fn (Builder $query) => $query->where('status', $status))
                ->when($filters['property'], fn (Builder $query, int $id) => $query->where('property_id', $id))
                ->when($filters['booking'], fn (Builder $query, int $id) => $query->where('booking_id', $id))
                ->when($cleaner === 'unassigned', fn (Builder $query) => $query->whereNull('cleaner_id'))
                ->when($cleaner && $cleaner !== 'unassigned', fn (Builder $query) => $query->where('cleaner_id', $cleaner))
                // Work still to do comes first, soonest at the top; finished work is newest first.
                ->orderByRaw('CASE WHEN status IN (?, ?) THEN 0 ELSE 1 END', CleaningTask::OPEN_STATUSES)
                ->orderByRaw('CASE WHEN status IN (?, ?) THEN window_start END', CleaningTask::OPEN_STATUSES)
                ->latest('window_start')->latest('id')
                ->paginate(15)->withQueryString(),
            'stats' => [
                'upcoming' => (clone $open)->count(),
                'same_day' => (clone $open)->where('is_same_day_turnover', true)->count(),
                'unassigned' => (clone $open)->whereNull('cleaner_id')->count(),
                'completed' => (clone $all)->where('status', CleaningTask::STATUS_COMPLETED)->count(),
            ],
        ];
    }

    /**
     * Plan the cleaning after a confirmed stay. Calling it again updates the same task.
     */
    public function scheduleForBooking(Booking $booking): CleaningTask
    {
        return $this->withLockedProperty($booking->property_id, function (Property $property) use ($booking): CleaningTask {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($booking->status !== Booking::STATUS_CONFIRMED) {
                $this->fail('Only a confirmed reservation can have a cleaning scheduled.');
            }

            $task = $booking->cleaningTask()->firstOrNew();

            if ($task->status === CleaningTask::STATUS_CANCELLED) {
                $task->status = CleaningTask::STATUS_SCHEDULED;
            }

            if ($task->is_open) {
                $this->plan($task, $property, $booking);
            }

            // This stay may start on the day an earlier one ends.
            $this->replanPreceding($property, $booking);

            return $task;
        });
    }

    /**
     * Drop the cleaning of a cancelled stay, and give the cleaning before it its time back.
     * Works whether it is called before or after the booking itself is cancelled.
     */
    public function cancelForBooking(Booking $booking): void
    {
        $this->withLockedProperty($booking->property_id, function (Property $property) use ($booking): void {
            $booking->cleaningTask()->open()->update([
                'status' => CleaningTask::STATUS_CANCELLED,
                'is_same_day_turnover' => false,
                'next_booking_id' => null,
            ]);

            $this->replanPreceding($property, $booking, cancelled: true);

            // Finished cleanings keep their times but no longer point at the cancelled stay.
            CleaningTask::query()->where('next_booking_id', $booking->id)
                ->update(['is_same_day_turnover' => false, 'next_booking_id' => null]);
        });
    }

    /**
     * Apply a property's changed check-in and check-out times to cleanings not yet started.
     */
    public function refreshWindows(Property $property): void
    {
        $this->withLockedProperty($property->id, fn (Property $property) => CleaningTask::query()
            ->where('property_id', $property->id)
            ->where('status', CleaningTask::STATUS_SCHEDULED)
            ->whereDate('scheduled_date', '>=', today())
            ->with('booking')->get()
            ->each(fn (CleaningTask $task) => $this->plan($task, $property, $task->booking)));
    }

    /**
     * Assign a cleaner, move the cleaning forward, or change its times and notes.
     *
     * @param  array{cleaner_id?: int|null, status?: string, notes?: string|null, window_start?: string|null, window_end?: string|null}  $data
     */
    public function updateTask(User $host, CleaningTask $task, array $data): CleaningTask
    {
        return $this->withLockedProperty($task->property_id, function (Property $property) use ($host, $task, $data): CleaningTask {
            $task = CleaningTask::query()->lockForUpdate()->findOrFail($task->id)->setRelation('property', $property);
            Gate::forUser($host)->authorize('update', $task);

            if ($task->status === CleaningTask::STATUS_CANCELLED) {
                $this->fail('This cleaning was cancelled with its reservation.');
            }

            if (array_key_exists('cleaner_id', $data)) {
                $task->cleaner()->associate($data['cleaner_id'] ? $host->cleaners()->findOrFail($data['cleaner_id']) : null);
            }

            if (array_key_exists('notes', $data)) {
                $task->notes = $data['notes'];
            }

            if (array_key_exists('window_start', $data) && array_key_exists('window_end', $data)) {
                $this->changeWindow($task, $property, $data['window_start'], $data['window_end']);
            }

            if (isset($data['status'])) {
                $this->moveTo($task, $data['status']);
            }

            $task->save();

            return $task;
        });
    }

    /** Set the date, turnover link and time window from the bookings as they are now. */
    private function plan(CleaningTask $task, Property $property, Booking $booking, ?Booking $cancelled = null): void
    {
        $next = $property->bookings()
            ->whereKeyNot($booking->id)
            ->when($cancelled, fn (Builder $query) => $query->whereKeyNot($cancelled->id))
            ->whereIn('status', self::REAL_STAYS)
            ->where('check_in', $booking->check_out->toDateString())
            ->orderBy('id')->first();

        $task->fill([
            'property_id' => $property->id,
            'scheduled_date' => $booking->check_out,
            'is_same_day_turnover' => $next !== null,
            'next_booking_id' => $next?->id,
        ]);

        $automatic = $this->automaticWindow($task, $property);
        $keepsCustom = $task->has_custom_window
            && $task->window_start->gte($automatic['window_start'])
            && ($next === null || $task->window_end->lte($automatic['window_end']));

        if (! $keepsCustom) {
            $task->fill([...$automatic, 'has_custom_window' => false]);
        }

        $task->save();
    }

    private function replanPreceding(Property $property, Booking $booking, bool $cancelled = false): void
    {
        CleaningTask::query()->open()
            ->where('property_id', $property->id)
            ->whereHas('booking', fn (Builder $query) => $query
                ->whereKeyNot($booking->id)
                ->whereIn('status', self::REAL_STAYS)
                ->where('check_out', $booking->check_in->toDateString()))
            ->with('booking')->get()
            ->each(fn (CleaningTask $task) => $this->plan($task, $property, $task->booking, $cancelled ? $booking : null));
    }

    /**
     * From check-out until the next guest arrives, or until the normal end of the cleaning day.
     */
    private function automaticWindow(CleaningTask $task, Property $property): array
    {
        $start = $property->checkOutAt($task->scheduled_date);
        $end = $property->checkInAt($task->scheduled_date);

        if (! $task->is_same_day_turnover) {
            $end = $end->max($start->setTimeFromTimeString(config('booking.cleaning_end_time')))
                ->max($start->addHours(2))
                ->min($start->setTime(23, 59));
        }

        return ['window_start' => $start, 'window_end' => $end];
    }

    private function changeWindow(CleaningTask $task, Property $property, ?string $from, ?string $to): void
    {
        // Saving only the notes sends the times back unchanged.
        if ($from === $task->window_start->format('H:i') && $to === $task->window_end->format('H:i')) {
            return;
        }

        if (! $task->is_open) {
            $this->fail('This cleaning is finished, so its times can no longer change.', 'window_start');
        }

        $automatic = $this->automaticWindow($task, $property);

        if ($from === null || $to === null) {
            $task->fill([...$automatic, 'has_custom_window' => false]);

            return;
        }

        $start = $automatic['window_start']->setTimeFromTimeString($from);
        $end = $automatic['window_start']->setTimeFromTimeString($to);

        if ($start->lt($automatic['window_start'])) {
            $this->fail('The guest may stay until '.$automatic['window_start']->format('g:i A').', so cleaning cannot start earlier.', 'window_start');
        }

        if ($end->lte($start)) {
            $this->fail('The end time must be later than the start time.', 'window_end');
        }

        if ($task->is_same_day_turnover && $end->gt($automatic['window_end'])) {
            $this->fail('The next guest arrives from '.$automatic['window_end']->format('g:i A').', so cleaning must end by then.', 'window_end');
        }

        $task->fill([
            'window_start' => $start,
            'window_end' => $end,
            'has_custom_window' => ! ($start->eq($automatic['window_start']) && $end->eq($automatic['window_end'])),
        ]);
    }

    private function moveTo(CleaningTask $task, string $status): void
    {
        if ((self::NEXT_STATUS[$task->status] ?? null) !== $status) {
            $this->fail('This cleaning is '.strtolower($task->status_label).', so that step is not available.');
        }

        if ($status === CleaningTask::STATUS_IN_PROGRESS && ! $task->can_start) {
            $this->fail('You can start this cleaning on '.$task->scheduled_date->format('M j').', when the guest checks out.');
        }

        $task->status = $status;
        $task->setAttribute($status === CleaningTask::STATUS_IN_PROGRESS ? 'started_at' : 'completed_at', now());
    }

    private function withLockedProperty(int $propertyId, Closure $action): mixed
    {
        // Property first, like booking and approval, so a turnover is never planned from half-saved stays.
        return DB::transaction(fn (): mixed => $action(Property::query()->lockForUpdate()->findOrFail($propertyId)), 3);
    }

    private function fail(string $message, string $field = 'cleaning'): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
