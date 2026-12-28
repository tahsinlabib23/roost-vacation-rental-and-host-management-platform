<?php

namespace App\Http\Controllers;

use App\Http\Requests\Bookings\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Property;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;

class BookingController extends Controller
{
    public function store(StoreBookingRequest $request, BookingService $service): RedirectResponse
    {
        $property = Property::findOrFail($request->integer('property_id'));
        // The deposit-page form uses the same availability, discounts,
        // approval and check-in workflow as the main booking page.
        $booking = $service->book($request->user(), $property, $request->validated());

        return redirect()->route('deposits.index')->with('status',
            $booking->status === Booking::STATUS_CONFIRMED
                ? "Booking #{$booking->id} confirmed at {$property->title}."
                : "Booking #{$booking->id} requested at {$property->title}; awaiting host approval.");
    }

    public function destroy(Booking $booking): RedirectResponse
    {
        $user = auth()->user();
        $booking->loadMissing('property');

        $isOwnerOrGuest = (int) $booking->guest_id === (int) $user->id
            || (int) ($booking->property?->host_id ?? 0) === (int) $user->id
            || $user->role === 'admin';

        abort_unless($isOwnerOrGuest, 403);

        $booking->delete();

        return redirect()
            ->route('dashboard')
            ->with('status', "Booking #{$booking->id} removed.");
    }
}
