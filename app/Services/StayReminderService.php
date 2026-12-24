<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Property;
use App\Models\StayReminder;
use App\Notifications\CheckInReminderNotification;
use App\Notifications\DepartureGuidelinesNotification;
use App\Notifications\HouseGuidebookNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Decides which reminders are due for confirmed stays and sends each of them once.
 */
class StayReminderService
{
    private const NOTIFICATIONS = [
        StayReminder::TYPE_CHECK_IN => CheckInReminderNotification::class,
        StayReminder::TYPE_GUIDEBOOK => HouseGuidebookNotification::class,
        StayReminder::TYPE_DEPARTURE => DepartureGuidelinesNotification::class,
    ];

    /**
     * @return array{sent: int, skipped: int, failed: int} skipped counts due reminders that were already handled
     */
    public function dispatchDueReminders(): array
    {
        $counts = ['sent' => 0, 'skipped' => 0, 'failed' => 0];
        $longestLead = max(config('booking.reminders.check_in_hours_before'), config('booking.reminders.guidebook_hours_before'));

        Booking::query()
            ->where('status', Booking::STATUS_CONFIRMED)
            ->where('check_in', '<=', now()->addHours($longestLead)->toDateString())
            ->where('check_out', '>=', today()->toDateString())
            ->with(['property.checkInGuide', 'stayReminders'])
            ->lazyById(100)
            ->each(function (Booking $booking) use (&$counts): void {
                foreach (array_keys(StayReminder::TYPES) as $type) {
                    if ($this->isDue($booking, $type)) {
                        $counts[$this->dispatch($booking, $type)]++;
                    }
                }
            });

        return $counts;
    }

    /**
     * When a reminder may be sent: from the first moment up to, but not including, the second.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function window(Booking $booking, string $type): array
    {
        $arrival = $booking->property->checkInAt($booking->check_in);
        $departure = $booking->property->checkOutAt($booking->check_out);
        $hours = config('booking.reminders');

        return match ($type) {
            StayReminder::TYPE_CHECK_IN => [$arrival->subHours($hours['check_in_hours_before']), $arrival],
            StayReminder::TYPE_GUIDEBOOK => [$arrival->subHours($hours['guidebook_hours_before']), $departure],
            // On a short stay this never goes out before the guest has arrived.
            StayReminder::TYPE_DEPARTURE => [$departure->subHours($hours['departure_hours_before'])->max($arrival), $departure],
        };
    }

    public function isDue(Booking $booking, string $type): bool
    {
        [$opens, $closes] = $this->window($booking, $type);

        return $booking->status === Booking::STATUS_CONFIRMED && $opens->lte(now()) && $closes->gt(now());
    }

    /**
     * The state of all three reminders, for the host's reservation page.
     *
     * @return array<int, array{label: string, state: string, at: \Carbon\CarbonInterface|null}>
     */
    public function statusFor(Booking $booking): array
    {
        $reminders = $booking->stayReminders->keyBy('reminder_type');

        return array_map(function (string $type) use ($booking, $reminders): array {
            [$opens] = $this->window($booking, $type);
            $reminder = $reminders->get($type);
            $due = $this->isDue($booking, $type);

            [$state, $at] = match (true) {
                $reminder?->status === StayReminder::STATUS_SENT => ['sent', $reminder->sent_at],
                $booking->status === Booking::STATUS_CANCELLED => ['cancelled', null],
                $due && $reminder?->can_retry => ['retrying', null],
                $reminder !== null => ['failed', null],
                $due => ['due', null],
                $booking->status === Booking::STATUS_CONFIRMED && $opens->isFuture() => ['upcoming', $opens],
                default => ['missed', null],
            };

            return ['label' => StayReminder::TYPES[$type], 'state' => $state, 'at' => $at];
        }, array_keys(StayReminder::TYPES));
    }

    private function dispatch(Booking $booking, string $type): string
    {
        $existing = $booking->stayReminders->firstWhere('reminder_type', $type);

        if ($existing && ! $existing->can_retry) {
            return 'skipped';
        }

        $reminder = $this->claim($booking, $type);

        return $reminder ? $this->deliver($reminder) : 'skipped';
    }

    /**
     * Reserve the reminder before anything is sent, so a second run cannot send it too.
     */
    private function claim(Booking $booking, string $type): ?StayReminder
    {
        try {
            return DB::transaction(function () use ($booking, $type): ?StayReminder {
                // Rechecked under a lock: the stay may have just been cancelled, or another run may be ahead.
                $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

                if (! $this->isDue($booking, $type)) {
                    return null;
                }

                $reminder = $booking->stayReminders()->firstOrNew(['reminder_type' => $type]);

                if ($reminder->exists && ! $reminder->can_retry) {
                    return null;
                }

                $reminder->fill([
                    'recipient_id' => $booking->guest_id,
                    'scheduled_for' => $this->window($booking, $type)[0],
                    'status' => StayReminder::STATUS_FAILED,
                    'error_message' => null,
                ])->save();

                return $reminder;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return null;
        }
    }

    private function deliver(StayReminder $reminder): string
    {
        try {
            $booking = $reminder->booking()->firstOrFail();
            // Serialize final delivery with cancellation, using its property-then-booking lock order.
            $sent = DB::transaction(function () use ($reminder, $booking): bool {
                Property::query()->lockForUpdate()->findOrFail($booking->property_id);
                $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
                $current = StayReminder::query()->lockForUpdate()->findOrFail($reminder->id);
                if (! $this->isDue($booking, $reminder->reminder_type) || $current->status === StayReminder::STATUS_SENT) {
                    return false;
                }
                $booking->load(['guest', 'property.host', 'property.checkInGuide', 'accessCode']);
                $notification = new (self::NOTIFICATIONS[$reminder->reminder_type])($booking);
                // A failed email rolls back the inbox copy and delivery state together.
                $this->record($reminder, ['status' => StayReminder::STATUS_SENT, 'sent_at' => now()]);
                $booking->guest->notify($notification);

                return true;
            }, 3);

            return $sent ? 'sent' : 'skipped';
        } catch (Throwable $exception) {
            report($exception);
            $this->record($reminder, ['error_message' => str($exception->getMessage() ?: $exception::class)->limit(1000)->toString()]);

            return 'failed';
        }
    }

    private function record(StayReminder $reminder, array $values): void
    {
        StayReminder::query()->whereKey($reminder->id)->update($values);
    }
}
