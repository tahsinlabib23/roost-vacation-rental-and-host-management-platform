<?php

namespace App\Http\Controllers\CheckIn;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\AccessCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Host actions on a reservation's access code. */
class AccessCodeController extends Controller
{
    public function regenerate(Request $request, Booking $booking, AccessCodeService $service): RedirectResponse
    {
        Gate::authorize('manageAccessCode', $booking);
        $service->regenerateCode($booking, $request->user());

        return redirect()->route('host.reservations.show', $booking)
            ->with('status', 'A new access code is ready. Any earlier code has stopped working.');
    }

    public function revoke(Request $request, Booking $booking, AccessCodeService $service): RedirectResponse
    {
        Gate::authorize('manageAccessCode', $booking);
        $service->revokeCode($booking, $request->user());

        return redirect()->route('host.reservations.show', $booking)
            ->with('status', 'The access code has been revoked.');
    }
}
