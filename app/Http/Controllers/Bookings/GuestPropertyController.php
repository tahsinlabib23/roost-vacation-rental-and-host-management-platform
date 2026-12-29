<?php

namespace App\Http\Controllers\Bookings;

use App\Http\Controllers\Controller;
use App\Http\Requests\SearchPropertiesRequest;
use App\Models\AmenityCategory;
use App\Models\Booking;
use App\Models\Property;
use App\Services\CancellationPolicyDetails;
use App\Services\PropertySearchService;
use App\Services\PublishedReviewReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Guest property browsing, advanced search & geographical filtering (F3), and property details (F4).
 */
class GuestPropertyController extends Controller
{
    public function index(SearchPropertiesRequest $request, PropertySearchService $search): View
    {
        Gate::authorize('browse', Property::class);

        $result = $search->search($request->validated());

        return view('properties.browse', [
            'properties' => $result['properties'],
            'filters' => $result['filters'],
            'geoActive' => $result['geo_active'],
            'activeFilterCount' => $result['active_filter_count'],
            'amenityCategories' => AmenityCategory::query()
                ->active()
                ->whereHas('activeAmenities')
                ->with('activeAmenities')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'geoPresets' => config('geo.presets', []),
            'radiusOptions' => config('geo.radius_options', [5, 10, 25, 50, 100, 250]),
        ]);
    }

    public function show(Request $request, Property $property, PublishedReviewReader $reader): View
    {
        Gate::authorize('view', $property);

        return view('properties.show', [
            'property' => $property->load(['host', 'photos', 'rooms.beds', 'amenities' => fn ($query) => $query->active()]),
            'canBook' => $request->user()->can('create', [Booking::class, $property]),
            'propertyScore' => $reader->summary($reader->propertyQuery($property), 'property_rating'),
            'hostScore' => $reader->summary($reader->hostQuery($property->host), 'host_rating'),
            'policyDetails' => app(CancellationPolicyDetails::class)
                ->describe(config('cancellation.policies.'.$property->cancellation_policy)),
        ]);
    }
}
