<?php

namespace App\Http\Controllers\Bookings;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelBookingRequest;
use App\Models\Booking;
use App\Services\BookingCancellationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingCancellationController extends Controller
{
    public function show(Request $request, Booking $booking, BookingCancellationService $service): JsonResponse|View
    {
        Gate::authorize('cancel', $booking);
        $booking->load(['property.host', 'cancellation.cancelledBy']);
        $details = $service->details($booking);
        $reference = (string) Str::uuid();
        if ($details['cancellationQuote']) {
            // Keep one active confirmation per booking in this browser session.
            $request->session()->put('cancellation_quotes.'.$booking->id, [
                'reference' => $reference,
                'quote' => $details['cancellationQuote'],
            ]);
        }
        if ($request->expectsJson()) {
            if (! $details['cancellationQuote']) {
                $service->preview($request->user(), $booking);
            }
            return response()->json([
                ...$details['cancellationQuote'],
                'quote_reference' => $reference,
            ]);
        }

        return view('cancellations.show', [
            ...$details, 'booking' => $booking, 'quoteReference' => $reference,
        ]);
    }

    public function store(CancelBookingRequest $request, Booking $booking, BookingCancellationService $service): RedirectResponse
    {
        $saved = $request->session()->get('cancellation_quotes.'.$booking->id);
        if (! $saved || $saved['reference'] !== $request->validated('quote_reference')) {
            return redirect()->route('bookings.cancellation.show', $booking)
                ->withInput($request->only('reason'))
                ->withErrors(['cancellation' => 'Open the cancellation preview and review the amounts before confirming.']);
        }
        try {
            $service->cancel($request->user(), $booking, $request->validated('reason'), $saved['quote']);
        } catch (ValidationException $exception) {
            return redirect()->route('bookings.cancellation.show', $booking)
                ->withInput($request->only('reason'))->withErrors($exception->errors());
        }

        return redirect()->route('bookings.show', $booking)
            ->with('status', 'Your cancellation has been recorded.');
    }
}
