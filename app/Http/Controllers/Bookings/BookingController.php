<?php

namespace App\Http\Controllers\Bookings;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Property;
use App\Services\BookingService;
use App\Services\BookingCancellationService;
use App\Services\ReviewEligibility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Booking::class);

        $filters = $request->validate([
            'section' => ['nullable', 'in:current,past'],
            'q' => ['nullable', 'string', 'max:150'],
        ]);
        $section = $filters['section'] ?? 'current';
        $search = trim($filters['q'] ?? '');
        $owned = $request->user()->bookings();
        $bookings = (clone $owned)->{$section}()->searchStay($search)
            ->with('property.host');

        return view('bookings.index', [
            'section' => $section,
            'search' => $search,
            'counts' => [
                'current' => (clone $owned)->current()->count(),
                'past' => (clone $owned)->past()->count(),
            ],
            'bookings' => $section === 'current'
                ? $bookings->orderBy('check_in')->orderBy('id')->get()
                : $bookings->latest('check_in')->latest('id')->get(),
        ]);
    }

    /** Live price breakdown for the booking form. Saves nothing. */
    public function quote(StoreBookingRequest $request, Property $property, BookingService $service): JsonResponse
    {
        ['stay' => $stay, 'discount' => $discount] = $service->price(
            $request->user(), $property, $request->validated(),
        );

        return response()->json([
            'available' => $stay['available'],
            'unavailable_dates' => $stay['unavailable_dates'],
            'nights' => $stay['nights'],
            'minimum_nights' => $stay['minimum_nights'],
            'meets_minimum_stay' => $stay['meets_minimum_stay'],
            'minimum_stay_message' => $stay['minimum_stay_message'],
            'subtotal' => $discount['original_amount'],
            'discount_amount' => $discount['discount_amount'],
            'total' => $discount['final_amount'],
            'promotion_name' => $discount['promotion']?->name,
            'promotion_code' => $discount['promotion']?->code,
            'explanation' => $discount['explanation'],
        ]);
    }

    public function store(StoreBookingRequest $request, Property $property, BookingService $service): RedirectResponse
    {
        $booking = $service->book($request->user(), $property, $request->validated());

        return redirect()->route('bookings.show', $booking)->with(
            'status',
            $booking->status === Booking::STATUS_CONFIRMED
                ? 'Your stay is confirmed.'
                : 'Your request has been sent to the host.',
        );
    }

    public function show(Request $request, Booking $booking, ReviewEligibility $reviews, BookingCancellationService $cancellations): View
    {
        Gate::authorize('view', $booking);

        $booking->load(['property.host', 'property.checkInGuide', 'promotionRedemption.promotion', 'accessCode', 'cancellation.cancelledBy']);

        return view('bookings.show', [
            ...$cancellations->details($booking),
            'booking' => $booking,
            'canWriteReview' => $reviews->unavailableReason($booking, $request->user()) === null,
        ]);
    }
}
