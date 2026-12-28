<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Review;
use App\Models\User;

class ReviewDashboard
{
    public function __construct(private ReviewEligibility $eligibility) {}

    public function forUser(User $user, ?int $propertyId = null, string $search = ''): array
    {
        $host = $user->role === 'host';
        $received = $user->receivedReviews()->where('reviewer_role', $host ? 'guest' : 'host');
        $filter = function ($query) use ($search): void {
            if ($search !== '') {
                $query->where(function ($q) use ($search): void {
                    $q->whereHas('property', fn ($p) => $p->where('title', 'like', '%'.$search.'%'))
                        ->orWhereHas('reviewer', fn ($p) => $p->where('name', 'like', '%'.$search.'%'))
                        ->orWhereHas('reviewee', fn ($p) => $p->where('name', 'like', '%'.$search.'%'));
                });
            }
        };
        $ratingColumn = $host ? 'host_rating' : 'guest_rating';
        $bookings = Booking::query()->with(['property.host', 'guest'])
            ->when($host,
                fn ($query) => $query->whereHas('property', fn ($property) => $property->where('host_id', $user->id)),
                fn ($query) => $query->where('guest_id', $user->id))
            ->whereDoesntHave('reviews', fn ($query) => $query->where('reviewer_id', $user->id));
        $bookings->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
            ->whereHas('property', fn ($p) => $p->where('title', 'like', '%'.$search.'%'))
            ->orWhereHas('guest', fn ($p) => $p->where('name', 'like', '%'.$search.'%'))
            ->orWhereHas('property.host', fn ($p) => $p->where('name', 'like', '%'.$search.'%'))));
        $pending = $this->eligibility->openWindow($bookings)
            ->orderBy('check_out')->orderBy('id')->paginate(6, ['*'], 'pending_page');
        $pending->getCollection()->each(function ($booking): void {
            $booking->setAttribute('review_deadline', $this->eligibility->deadline($booking));
        });

        return [
            'isHostReviewer' => $host,
            'personalAverage' => (clone $received)->avg($ratingColumn),
            'personalCount' => (clone $received)->count(),
            'received' => $received->where($filter)->with(['booking', 'property', 'reviewer', 'reviewee'])
                ->latest('reviews.id')->paginate(6, ['reviews.*'], 'received_page'),
            'written' => $user->writtenReviews()->where($filter)->with(['booking', 'property', 'reviewer', 'reviewee'])
                ->latest('reviews.id')->paginate(6, ['reviews.*'], 'written_page'),
            'pending' => $pending,
            'propertyScores' => $host ? $user->properties()
                ->withAvg(['reviews as property_average' => fn ($q) => $q->where('reviewer_role', 'guest')], 'property_rating')
                ->withCount(['reviews as property_review_count' => fn ($q) => $q->where('reviewer_role', 'guest')])
                ->orderBy('title')->get() : null,
            'propertyFeedback' => $host ? Review::query()->where('reviewer_role', 'guest')
                ->when($search !== '', fn ($query) => $query->whereHas('reviewer', fn ($reviewer) => $reviewer
                    ->whereRaw("name LIKE ? ESCAPE '!'", ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%'])))
                ->when($propertyId, fn ($query) => $query->where('property_id', $propertyId))
                ->whereHas('property', fn ($query) => $query->where('host_id', $user->id))
                ->with(['booking', 'property', 'reviewer', 'reviewee'])
                ->latest('id')->paginate(6, ['*'], 'property_page') : null,
        ];
    }
}
