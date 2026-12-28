<?php

namespace App\Http\Controllers;

use App\Http\Requests\Bookings\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Property;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;

class BookingController extends Controller
{
    public function store(StoreBookingRequest $request): RedirectResponse
    {
        $user = $request->user();
        $property = Property::findOrFail($request->integer('property_id'));

        if ($property->status !== 'published') {
            return back()->withErrors(['property_id' => 'Only published properties can be booked.'])->withInput();
        }

        if ((int) $property->host_id === (int) $user->id) {
            return back()->withErrors(['property_id' => 'You cannot book your own property.'])->withInput();
        }

        $guestCount = $request->integer('guest_count');
        if ($guestCount > (int) $property->guest_capacity) {
            return back()->withErrors([
                'guest_count' => "This property accommodates up to {$property->guest_capacity} guests.",
            ])->withInput();
        }

        $checkIn = Carbon::parse($request->string('check_in')->toString())->startOfDay();
        $checkOut = Carbon::parse($request->string('check_out')->toString())->startOfDay();
        $nights = max(1, $checkIn->diffInDays($checkOut));
        $totalAmount = round($nights * (float) $property->nightly_rate, 2);

        $booking = Booking::create([
            'property_id' => $property->id,
            'guest_id' => $user->id,
            'check_in' => $checkIn->toDateString(),
            'check_out' => $checkOut->toDateString(),
            'guest_count' => $guestCount,
            'total_amount' => $totalAmount,
            'status' => 'confirmed',
        ]);

        return redirect()
            ->route('deposits.index')
            ->with('status', "Booking #{$booking->id} confirmed at {$property->title} for {$nights} night(s) (৳" . number_format($totalAmount, 2) . ').');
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
