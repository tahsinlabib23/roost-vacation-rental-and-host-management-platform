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

        return view('bookings.index', [
            'current' => $request->user()->bookings()->current()
                ->with('property')->orderBy('check_in')->orderBy('id')->get(),
            'past' => $request->user()->bookings()->past()
                ->with('property')->latest('check_in')->latest('id')->paginate(10),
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
