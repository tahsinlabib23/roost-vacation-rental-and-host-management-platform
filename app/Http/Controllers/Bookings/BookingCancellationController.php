<?php

namespace App\Http\Controllers\Bookings;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelBookingRequest;
use App\Models\Booking;
use App\Services\BookingCancellationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookingCancellationController extends Controller
{
    public function show(Request $request, Booking $booking, BookingCancellationService $service): JsonResponse
    {
        return response()->json($service->preview($request->user(), $booking));
    }

    public function store(CancelBookingRequest $request, Booking $booking, BookingCancellationService $service): RedirectResponse
    {
        $service->cancel($request->user(), $booking, $request->validated('reason'));

        return redirect()->route('bookings.show', $booking)
            ->with('status', 'Your cancellation has been recorded.');
    }
}
