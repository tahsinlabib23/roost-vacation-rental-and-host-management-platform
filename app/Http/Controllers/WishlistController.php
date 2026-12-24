<?php

namespace App\Http\Controllers;

use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        $properties = Property::whereIn('id', $request->session()->get('wishlist', []))->get();

        return view('properties.wishlist', compact('properties'));
    }

    public function toggle(Request $request, string $propertyId): RedirectResponse
    {
        $propertyId = filter_var($propertyId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($propertyId === false, 404);
        $wishlist = $request->session()->get('wishlist', []);
        if (in_array($propertyId, $wishlist)) {
            $wishlist = array_values(array_diff($wishlist, [$propertyId]));
        } else {
            $wishlist[] = $propertyId;
        }
        $request->session()->put('wishlist', $wishlist);

        return back()->with('status', 'Wishlist updated!');
    }
}
