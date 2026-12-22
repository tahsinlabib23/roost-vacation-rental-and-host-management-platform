<?php

namespace App\Http\Controllers\Promotions;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuestPromotionPreviewController extends Controller
{
    public function __invoke(Request $request): View
    {
        abort_unless($request->user()?->role === 'guest', 403);

        $properties = Property::query()
            ->where('status', 'published')
            ->with('host')
            ->orderBy('title')
            ->get();
        $requestedPropertyId = old('property_id', $request->integer('property_id'));
        $property = $requestedPropertyId
            ? $properties->firstWhere('id', (int) $requestedPropertyId)
            : null;
        $preview = $property ? session('guest_promotion_preview') : null;

        return view('promotions.guest-preview', [
            'properties' => $properties,
            'property' => $property,
            'preview' => $preview,
        ]);
    }
}
