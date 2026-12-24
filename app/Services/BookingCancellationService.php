<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingCancellation;
use App\Models\Property;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class BookingCancellationService
{
    public function __construct(private CancellationRefundCalculator $refunds) {}

    public function preview(User $guest, Booking $booking): array
    {
        Gate::forUser($guest)->authorize('cancel', $booking);

        return $this->refunds->calculate($booking);
    }

    public function cancel(User $guest, Booking $booking, ?string $reason = null): BookingCancellation
    {
        return DB::transaction(function () use ($guest, $booking, $reason): BookingCancellation {
            // Follow the booking and host approval lock order.
            $property = Property::query()->lockForUpdate()->findOrFail($booking->property_id);
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            $booking->setRelation('property', $property);
            Gate::forUser($guest)->authorize('cancel', $booking);

            $existing = $booking->cancellation()->first();
            if ($existing) {
                return $existing;
            }

            $cancelledAt = CarbonImmutable::now();
            $quote = $this->refunds->calculate($booking, $cancelledAt);
            $record = $booking->cancellation()->create([
                ...$quote,
                'cancelled_by' => $guest->id,
                'cancelled_at' => $cancelledAt,
                'reason' => $reason,
            ]);
            $booking->update([
                'status' => Booking::STATUS_CANCELLED,
                'cancellation_type' => $quote['type'],
            ]);

            return $record;
        }, 3);
    }
}
