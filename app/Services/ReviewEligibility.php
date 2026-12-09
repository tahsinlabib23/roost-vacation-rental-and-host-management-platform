<?php

namespace App\Services;

use App\Models\Booking;

class ReviewEligibility
{
    public function isCompletedStay(Booking $booking): bool
    {
        // Matches the existing dashboard's booking status convention.
        return $booking->status === 'completed'
            && $booking->check_out !== null
            && $booking->check_out->lt(today());
    }
}
