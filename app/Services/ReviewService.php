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
}
