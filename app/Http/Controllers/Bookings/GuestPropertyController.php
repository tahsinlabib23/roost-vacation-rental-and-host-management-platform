<?php

namespace App\Http\Controllers\Bookings;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Property;
use App\Services\CancellationPolicyDetails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Minimal guest browsing so F4 has somewhere to book from. F3 search can replace index().
 */
class GuestPropertyController extends Controller
{
    public function index(): View
    {
        Gate::authorize('browse', Property::class);

        return view('properties.browse', [
            'properties' => Property::query()->where('status', 'published')
                ->orderBy('title')->orderBy('id')->paginate(24),
        ]);
    }

    public function show(Request $request, Property $property): View
    {
        Gate::authorize('view', $property);

        return view('properties.show', [
            'property' => $property->load(['host', 'photos', 'rooms.beds', 'amenities' => fn ($query) => $query->active()]),
            'canBook' => $request->user()->can('create', [Booking::class, $property]),
            'policyDetails' => app(CancellationPolicyDetails::class)
                ->describe(config('cancellation.policies.'.$property->cancellation_policy)),
        ]);
    }
}
