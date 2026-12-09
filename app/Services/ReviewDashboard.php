<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Review;
use App\Models\User;

class ReviewDashboard
{
    public function __construct(private ReviewEligibility $eligibility) {}

    public function forUser(User $user): array
    {
        $host = $user->role === 'host';
        $received = $user->receivedReviews()->where('reviewer_role', $host ? 'guest' : 'host');
        $ratingColumn = $host ? 'host_rating' : 'guest_rating';
        $bookings = Booking::query()->with(['property.host', 'guest'])
            ->when($host,
                fn ($query) => $query->whereHas('property', fn ($property) => $property->where('host_id', $user->id)),
                fn ($query) => $query->where('guest_id', $user->id))
            ->whereDoesntHave('reviews', fn ($query) => $query->where('reviewer_id', $user->id));
        $pending = $this->eligibility->openWindow($bookings)
            ->orderBy('check_out')->orderBy('id')->paginate(6, ['*'], 'pending_page');
        $pending->getCollection()->each(function ($booking): void {
            $booking->setAttribute('review_deadline', $this->eligibility->deadline($booking));
        });

        return [
            'isHostReviewer' => $host,
            'personalAverage' => (clone $received)->avg($ratingColumn),
            'personalCount' => (clone $received)->count(),
            'received' => $received->with(['booking', 'property', 'reviewer', 'reviewee'])
                ->latest('reviews.id')->paginate(6, ['reviews.*'], 'received_page'),
            'written' => $user->writtenReviews()->with(['booking', 'property', 'reviewer', 'reviewee'])
                ->latest('reviews.id')->paginate(6, ['reviews.*'], 'written_page'),
            'pending' => $pending,
            'propertyScores' => $host ? $user->properties()
                ->withAvg(['reviews as property_average' => fn ($q) => $q->where('reviewer_role', 'guest')], 'property_rating')
                ->withCount(['reviews as property_review_count' => fn ($q) => $q->where('reviewer_role', 'guest')])
                ->orderBy('title')->paginate(6, ['*'], 'places_page') : null,
            'propertyFeedback' => $host ? Review::query()->where('reviewer_role', 'guest')
                ->whereHas('property', fn ($query) => $query->where('host_id', $user->id))
                ->with(['booking', 'property', 'reviewer', 'reviewee'])
                ->latest('id')->paginate(6, ['*'], 'property_page') : null,
        ];
    }
}
