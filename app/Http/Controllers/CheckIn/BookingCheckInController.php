<?php

namespace App\Http\Controllers\CheckIn;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** The guest's printable check-in page. */
class BookingCheckInController extends Controller
{
    public function show(Booking $booking): View
    {
        Gate::authorize('viewCheckIn', $booking);

        return view('check-in.show', [
            'booking' => $booking->load(['property.host', 'property.checkInGuide', 'accessCode']),
        ]);
    }
}
