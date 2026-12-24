<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingCancellation;
use App\Models\Property;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class BookingCancellationService
{
    public function __construct(
        private CancellationRefundCalculator $refunds,
        private AccessCodeService $accessCodes,
        private TurnoverService $turnovers,
    ) {}

    public function preview(User $guest, Booking $booking): array
    {
        Gate::forUser($guest)->authorize('cancel', $booking);

        return $this->refunds->calculate($booking);
    }

    /** Used after the controller has authorized access to the booking. */
    public function details(Booking $booking): array
    {
        $quote = null;
        $problem = null;
        if (! $booking->cancellation) {
            try {
                $quote = $this->refunds->calculate($booking);
            } catch (ValidationException $exception) {
                $problem = $exception->errors()['cancellation'][0];
            }
        }

        return [
            'cancellationQuote' => $quote,
            'cancellationProblem' => $problem,
            'policyDetails' => app(CancellationPolicyDetails::class)->describe($booking->cancellation_policy_snapshot),
        ];
    }

    public function cancel(User $guest, Booking $booking, ?string $reason = null, ?array $expectedQuote = null): BookingCancellation
    {
        return DB::transaction(function () use ($guest, $booking, $reason, $expectedQuote): BookingCancellation {
            // Follow the booking and host approval lock order.
            $property = Property::query()->lockForUpdate()->findOrFail($booking->property_id);
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            $booking->setRelation('property', $property);
            Gate::forUser($guest)->authorize('cancel', $booking);

            $existing = $booking->cancellation()->first();
            if ($existing) {
                $this->releaseDependencies($booking, $existing);
                return $existing;
            }

            $cancelledAt = CarbonImmutable::now();
            $quote = $this->refunds->calculate($booking, $cancelledAt);
            if ($expectedQuote !== null && $expectedQuote !== $quote) {
                throw ValidationException::withMessages([
                    'cancellation' => 'The cancellation terms or refund changed. Review the updated amounts and confirm again.',
                ]);
            }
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
            $this->releaseDependencies($booking, $record);

            return $record;
        }, 3);
    }

    private function releaseDependencies(Booking $booking, BookingCancellation $record): void
    {
        $this->accessCodes->endAccess($booking);
        $this->turnovers->cancelForBooking($booking);

        if ($record->type === Booking::CANCELLATION_WITHDRAWN) {
            $booking->promotionRedemption()->delete();
        }
    }
}
