<?php

namespace App\Http\Controllers\Bookings;

use App\Http\Controllers\Controller;
use App\Http\Requests\RejectBookingRequest;
use App\Models\Booking;
use App\Services\ReservationService;
use App\Services\BookingCancellationService;
use App\Services\ReviewEligibility;
use App\Services\StayReminderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HostReservationController extends Controller
{
    public function index(Request $request, ReservationService $service): View
    {
        Gate::authorize('viewAnyAsHost', Booking::class);

        $host = $request->user();
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['all', ...Booking::STATUSES])],
            'property' => ['nullable', 'integer', Rule::exists('properties', 'id')->where('host_id', $host->id)],
        ]);
        $status = $filters['status'] ?? 'all';
        $propertyId = isset($filters['property']) ? (int) $filters['property'] : null;

        return view('reservations.index', [
            ...$service->listFor($host, $status === 'all' ? null : $status, $propertyId),
            'status' => $status,
            'propertyId' => $propertyId,
            'properties' => $host->properties()->orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function show(Request $request, Booking $booking, ReservationService $service, StayReminderService $reminders, ReviewEligibility $reviews, BookingCancellationService $cancellations): View
    {
        Gate::authorize('viewAsHost', $booking);

        $booking->load(['property.checkInGuide', 'guest', 'promotionRedemption.promotion', 'accessCodes.issuer', 'cleaningTask.cleaner', 'cleaningTask.nextBooking.guest', 'stayReminders', 'cancellation.cancelledBy']);

        return view('reservations.show', [
            ...$cancellations->details($booking),
            'booking' => $booking,
            'canWriteReview' => $reviews->unavailableReason($booking, $request->user()) === null,
            'guestProfile' => $service->guestProfile($booking->guest),
            'reminders' => $reminders->statusFor($booking),
            'approvalProblem' => $booking->awaits_answer ? $service->approvalProblem($booking) : null,
        ]);
    }

    public function approve(Request $request, Booking $booking, ReservationService $service): RedirectResponse
    {
        Gate::authorize('approve', $booking);
        $service->approve($request->user(), $booking);

        return $this->backToReservation($booking, 'Reservation approved. The stay is confirmed.');
    }

    public function reject(RejectBookingRequest $request, Booking $booking, ReservationService $service): RedirectResponse
    {
        $service->reject($request->user(), $booking, $request->validated('decline_reason'));

        return $this->backToReservation($booking, 'Request declined. The dates are open again.');
    }

    public function complete(Request $request, Booking $booking, ReservationService $service): RedirectResponse
    {
        Gate::authorize('complete', $booking);
        $service->complete($request->user(), $booking);

        return $this->backToReservation($booking, 'Stay marked as completed.');
    }

    private function backToReservation(Booking $booking, string $status): RedirectResponse
    {
        return redirect()->route('host.reservations.show', $booking)->with('status', $status);
    }
}
