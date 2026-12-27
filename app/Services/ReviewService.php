<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReviewService
{
    public function __construct(private ReviewEligibility $eligibility) {}

    public function submit(Booking $booking, User $reviewer, array $data): Review
    {
        try {
            return DB::transaction(function () use ($booking, $reviewer, $data): Review {
                // Serializes submissions for a stay, including simultaneous requests.
                $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
                $booking->load('property');
                Gate::forUser($reviewer)->authorize('accessBooking', [Review::class, $booking]);
                if ($reason = $this->eligibility->unavailableReason($booking, $reviewer)) {
                    throw ValidationException::withMessages(['review' => $reason]);
                }
                $guest = $reviewer->role === Review::ROLE_GUEST;

                return $booking->reviews()->create([
                    ...Arr::only($data, $guest
                        ? ['host_rating', 'host_review', 'property_rating', 'property_review']
                        : ['guest_rating', 'guest_review']),
                    'property_id' => $booking->property_id,
                    'reviewer_id' => $reviewer->id,
                    'reviewee_id' => $guest ? $booking->property->host_id : $booking->guest_id,
                    'reviewer_role' => $reviewer->role,
                ]);
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['review' => 'You have already reviewed this stay.']);
        }
    }

    public function update(Review $review, User $reviewer, array $data): Review
    {
        return DB::transaction(function () use ($review, $reviewer, $data): Review {
            $review = $this->lockReview($review);
            Gate::forUser($reviewer)->authorize('update', $review);
            $review->update(Arr::only($data, $review->reviewer_role === Review::ROLE_GUEST
                ? ['host_rating', 'host_review', 'property_rating', 'property_review']
                : ['guest_rating', 'guest_review']));

            return $review;
        });
    }

    public function delete(Review $review, User $reviewer): void
    {
        DB::transaction(function () use ($review, $reviewer): void {
            $review = $this->lockReview($review);
            Gate::forUser($reviewer)->authorize('delete', $review);
            $review->delete();
        });
    }

    private function lockReview(Review $review): Review
    {
        // Use the submission lock order so deleting and re-submitting cannot race.
        $booking = Booking::query()->lockForUpdate()->findOrFail($review->booking_id);
        $booking->load('property');
        $review = Review::query()->lockForUpdate()->findOrFail($review->id);
        $review->setRelation('booking', $booking);

        return $review;
    }
}
