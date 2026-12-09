<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\Review;
use App\Models\User;
use App\Services\ReviewEligibility;

class ReviewPolicy
{
    public function __construct(private ReviewEligibility $eligibility) {}

    public function accessBooking(User $user, Booking $booking): bool
    {
        return $this->eligibility->isParticipant($booking, $user);
    }

    public function view(User $user, Review $review): bool
    {
        return in_array((int) $user->id, [(int) $review->reviewer_id, (int) $review->reviewee_id], true);
    }
}
