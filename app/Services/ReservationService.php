<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Property;
use App\Models\Review;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * The host's side of a booking: reviewing, approving, rejecting and completing it.
 */
class ReservationService
{
    public function __construct(
        private BookingService $bookings,
        private AccessCodeService $accessCodes,
        private TurnoverService $turnovers,
    ) {}

    /**
     * @return array{reservations: \Illuminate\Contracts\Pagination\LengthAwarePaginator, stats: array<string, int>}
     */
    public function listFor(User $host, ?string $status = null, ?int $propertyId = null): array
    {
        // Overdue requests are cancelled first, so the list never offers one to answer.
        $this->bookings->expireOverdueRequests(host: $host);

        $all = Booking::query()->whereHas('property', fn (Builder $query) => $query->where('host_id', $host->id));
        $confirmed = (clone $all)->where('status', Booking::STATUS_CONFIRMED);

        return [
            'reservations' => (clone $all)
                ->with(['guest', 'property'])
                ->when($status, fn (Builder $query) => $query->where('status', $status))
                ->when($propertyId, fn (Builder $query) => $query->where('property_id', $propertyId))
                ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [Booking::STATUS_PENDING])
                ->latest('check_in')->latest('id')
                ->paginate(15)->withQueryString(),
            'stats' => [
                'pending' => (clone $all)->where('status', Booking::STATUS_PENDING)->count(),
                'upcoming' => (clone $confirmed)->whereDate('check_in', '>=', today())->count(),
                'to_complete' => (clone $confirmed)->whereDate('check_out', '<=', today())->count(),
                'completed' => (clone $all)->where('status', Booking::STATUS_COMPLETED)->count(),
            ],
        ];
    }

    /**
     * What a host may see about a guest before deciding.
     *
     * @return array{completed_stays: int, average_rating: float|null, review_count: int, reviews: \Illuminate\Support\Collection}
     */
    public function guestProfile(User $guest): array
    {
        $reviews = $guest->receivedReviews()->where('reviewer_role', Review::ROLE_HOST);
        $average = (clone $reviews)->avg('guest_rating');

        return [
            'completed_stays' => $guest->bookings()->where('status', Booking::STATUS_COMPLETED)->count(),
            'average_rating' => $average === null ? null : (float) $average,
            'review_count' => (clone $reviews)->count(),
            'reviews' => $reviews->with(['reviewer', 'property'])->latest('id')->take(5)->get(),
        ];
    }

    public function approve(User $host, Booking $booking): Booking
    {
        return $this->changeLocked($host, $booking, 'approve', function (Booking $booking): void {
            $this->ensurePending($booking);

            if ($problem = $this->approvalProblem($booking)) {
                $this->fail($problem);
            }

            $booking->update([
                'status' => Booking::STATUS_CONFIRMED,
                'confirmed_at' => now(),
                'decided_at' => now(),
            ]);

            $this->accessCodes->provisionForBooking($booking);
            $this->turnovers->scheduleForBooking($booking);
        });
    }

    public function reject(User $host, Booking $booking, string $reason): Booking
    {
        return $this->changeLocked($host, $booking, 'reject', function (Booking $booking) use ($reason): void {
            $this->ensurePending($booking);

            $booking->update([
                'status' => Booking::STATUS_REJECTED,
                'decided_at' => now(),
                'decline_reason' => $reason,
            ]);

            // The guest can use the coupon again.
            $booking->promotionRedemption()->delete();
        });
    }

    public function complete(User $host, Booking $booking): Booking
    {
        return $this->changeLocked($host, $booking, 'complete', function (Booking $booking): void {
            if ($booking->status !== Booking::STATUS_CONFIRMED) {
                $this->fail('Only a confirmed stay can be marked completed.');
            }

            if (! $booking->can_be_completed) {
                $this->fail('You can mark this stay completed from its check-out date.');
            }

            $booking->update(['status' => Booking::STATUS_COMPLETED]);
            $this->accessCodes->endAccess($booking);
        });
    }

    /**
     * Why a pending request cannot be approved right now, or null when it can.
     *
     * PropertyPricingService::quote() is not used here: it treats every pending
     * booking as unavailable, so a request would always block itself.
     */
    public function approvalProblem(Booking $booking): ?string
    {
        if ($booking->property->checkInAt($booking->check_in)->isPast()) {
            return 'Check-in time has passed, so this request can no longer be approved.';
        }

        $overlaps = Booking::query()
            ->whereKeyNot($booking->id)
            ->where('property_id', $booking->property_id)
            ->holdingDates()
            ->where('check_in', '<', $booking->check_out->toDateString())
            ->where('check_out', '>', $booking->check_in->toDateString())
            ->exists();

        if ($overlaps) {
            return 'Another booking or open request already covers some of these nights.';
        }

        $blocked = $booking->property->calendarDays()
            ->where('is_available', false)
            ->where('calendar_date', '>=', $booking->check_in->toDateString())
            ->where('calendar_date', '<', $booking->check_out->toDateString())
            ->exists();

        return $blocked ? 'You have blocked some of these nights on your calendar.' : null;
    }

    private function changeLocked(User $host, Booking $booking, string $ability, Closure $change): Booking
    {
        // Saved separately, so the request stays cancelled when the action below is refused.
        $this->bookings->expireOverdueRequests($booking->property);

        return DB::transaction(function () use ($host, $booking, $ability, $change): Booking {
            // Same order as BookingService::book(): property first, then booking.
            $property = Property::query()->lockForUpdate()->findOrFail($booking->property_id);
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            $booking->setRelation('property', $property);

            Gate::forUser($host)->authorize($ability, $booking);
            $change($booking);

            return $booking;
        }, 3);
    }

    private function ensurePending(Booking $booking): void
    {
        if ($booking->request_expired || ($booking->status === Booking::STATUS_PENDING && $booking->expires_at?->isPast())) {
            $this->fail('This request expired before it was answered.');
        }

        if ($booking->status !== Booking::STATUS_PENDING) {
            $this->fail("This reservation is already {$booking->status}.");
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['reservation' => $message]);
    }
}
