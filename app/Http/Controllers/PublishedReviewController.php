<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\User;
use App\Services\PublishedReviewReader;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublishedReviewController extends Controller
{
    public function guest(Request $request, User $guest, PublishedReviewReader $reader): View
    {
        abort_unless(in_array($request->user()->role, ['guest', 'host'], true), 403);
        abort_unless($guest->role === 'guest', 404);

        return view('reviews.published', $reader->page($reader->guestQuery($guest), 'guest_rating') + [
            'targetName' => $guest->name, 'targetDescription' => 'Host feedback about stays and communication',
            'kind' => 'guest', 'ratingColumn' => 'guest_rating', 'commentColumn' => 'guest_review',
            'backUrl' => route('reviews.search'), 'backLabel' => 'Back to review search',
        ]);
    }
    public function property(Request $request, Property $property, PublishedReviewReader $reader): View
    {
        abort_unless(in_array($request->user()->role, ['guest', 'host'], true), 403);
        abort_unless($property->status === 'published', 404);

        return view('reviews.published', $reader->page($reader->propertyQuery($property), 'property_rating') + [
            'targetName' => $property->title, 'targetDescription' => $property->location,
            'kind' => 'property', 'ratingColumn' => 'property_rating', 'commentColumn' => 'property_review',
            'backUrl' => $request->user()->can('view', $property) ? route('properties.show', $property) : route('reviews.index'),
            'backLabel' => $request->user()->can('view', $property) ? 'Back to property' : 'Back to reviews',
        ]);
    }

    public function host(Request $request, User $host, PublishedReviewReader $reader): View
    {
        abort_unless(in_array($request->user()->role, ['guest', 'host'], true), 403);
        abort_unless($host->role === 'host' && $host->properties()->where('status', 'published')->exists(), 404);

        return view('reviews.published', $reader->page($reader->hostQuery($host), 'host_rating') + [
            'targetName' => $host->name, 'targetDescription' => 'Guest feedback about hosting and hospitality',
            'kind' => 'host', 'ratingColumn' => 'host_rating', 'commentColumn' => 'host_review',
            'backUrl' => route('reviews.index'), 'backLabel' => 'Back to reviews',
        ]);
    }
}
