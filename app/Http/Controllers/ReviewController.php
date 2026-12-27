<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Booking;
use App\Models\Review;
use App\Services\ReviewEligibility;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request, \App\Services\ReviewDashboard $dashboard): View
    {
        abort_unless(in_array($request->user()->role, ['host', 'guest'], true), 403);

        $section = $request->route('section', 'overview');
        $property = null;
        if ($section === 'property') {
            $property = $request->user()->properties()
                ->withAvg(['reviews as property_average' => fn ($query) => $query->where('reviewer_role', 'guest')], 'property_rating')
                ->withCount(['reviews as property_review_count' => fn ($query) => $query->where('reviewer_role', 'guest')])
                ->findOrFail($request->route('property'));
        }

        $search = trim($request->validate(['q' => ['nullable', 'string', 'max:150']])['q'] ?? '');

        return view('reviews.index', $dashboard->forUser($request->user(), $property?->id, $search) + compact('section', 'property', 'search'));
    }

    public function create(Request $request, Booking $booking, ReviewEligibility $eligibility): View
    {
        Gate::authorize('accessBooking', [Review::class, $booking]);
        $booking->load(['property.host', 'guest']);

        return view('reviews.create', [
            'booking' => $booking,
            'isGuestReviewer' => $request->user()->role === 'guest',
            'unavailableReason' => $eligibility->unavailableReason($booking, $request->user()),
            'deadline' => $eligibility->deadline($booking),
            'existingReview' => $booking->reviews()->where('reviewer_id', $request->user()->id)->first(),
        ]);
    }

    public function store(StoreReviewRequest $request, Booking $booking, ReviewService $service): RedirectResponse
    {
        $review = $service->submit($booking, $request->user(), $request->validated());

        return redirect()->route('reviews.show', $review)->with('status', 'Your review has been published.');
    }

    public function show(Review $review): View
    {
        Gate::authorize('view', $review);
        $review->load(['booking', 'property', 'reviewer', 'reviewee']);

        return view('reviews.show', ['review' => $review]);
    }
}
