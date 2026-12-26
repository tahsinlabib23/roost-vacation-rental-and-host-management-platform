<?php

namespace App\Http\Controllers;

use App\Http\Requests\Wishlists\AddWishlistItemRequest;
use App\Http\Requests\Wishlists\StoreWishlistCollectionRequest;
use App\Models\Property;
use App\Models\WishlistCollection;
use App\Models\WishlistItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WishlistCollectionController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $neighborhoodFilter = trim($request->string('neighborhood')->toString());

        $collections = $user->wishlistCollections()
            ->with(['items.property'])
            ->latest()
            ->get();

        $propertiesQuery = Property::query()
            ->where('status', 'published')
            ->with('host')
            ->orderBy('title');

        if ($neighborhoodFilter !== '') {
            $propertiesQuery->where('location', 'like', '%' . $neighborhoodFilter . '%');
        }

        $browseProperties = $propertiesQuery->get();

        $neighborhoods = Property::query()
            ->where('status', 'published')
            ->select('location')
            ->distinct()
            ->orderBy('location')
            ->pluck('location');

        $savedPropertyIds = WishlistItem::query()
            ->whereIn('wishlist_collection_id', $collections->pluck('id'))
            ->pluck('property_id')
            ->unique()
            ->values();

        return view('wishlists.index', [
            'collections' => $collections,
            'browseProperties' => $browseProperties,
            'neighborhoods' => $neighborhoods,
            'neighborhoodFilter' => $neighborhoodFilter,
            'savedPropertyIds' => $savedPropertyIds,
        ]);
    }

    public function store(StoreWishlistCollectionRequest $request): RedirectResponse
    {
        $user = $request->user();
        $isPublic = $request->boolean('is_public');

        $collection = $user->wishlistCollections()->create([
            'name' => $request->string('name')->toString(),
            'neighborhood' => $request->input('neighborhood'),
            'description' => $request->input('description'),
            'is_public' => $isPublic,
        ]);

        if ($isPublic) {
            $collection->ensureShareToken();
        }

        return redirect()
            ->route('wishlists.show', $collection)
            ->with('status', "Collection \"{$collection->name}\" created.");
    }

    public function show(WishlistCollection $collection): View
    {
        $this->authorize('view', $collection);
        $collection->load(['items.property.host', 'user']);

        return view('wishlists.show', [
            'collection' => $collection,
            'isOwner' => (int) $collection->user_id === (int) Auth::id(),
        ]);
    }

    public function update(StoreWishlistCollectionRequest $request, WishlistCollection $collection): RedirectResponse
    {
        $this->authorize('update', $collection);

        $isPublic = $request->boolean('is_public');

        $collection->update([
            'name' => $request->string('name')->toString(),
            'neighborhood' => $request->input('neighborhood'),
            'description' => $request->input('description'),
            'is_public' => $isPublic,
        ]);

        if ($isPublic) {
            $collection->ensureShareToken();
        }

        return redirect()
            ->route('wishlists.show', $collection)
            ->with('status', 'Collection updated.');
    }

    public function destroy(WishlistCollection $collection): RedirectResponse
    {
        $this->authorize('delete', $collection);
        $collection->delete();

        return redirect()
            ->route('wishlists.index')
            ->with('status', 'Collection deleted.');
    }

    public function addProperty(AddWishlistItemRequest $request, WishlistCollection $collection): RedirectResponse
    {
        $this->authorize('update', $collection);

        WishlistItem::updateOrCreate(
            [
                'wishlist_collection_id' => $collection->id,
                'property_id' => $request->integer('property_id'),
            ],
            [
                'note' => $request->input('note'),
                'priority' => $request->integer('priority', 2),
            ]
        );

        return back()->with('status', 'Property saved to "' . $collection->name . '".');
    }

    public function removeProperty(WishlistCollection $collection, Property $property): RedirectResponse
    {
        $this->authorize('update', $collection);

        $collection->items()->where('property_id', $property->id)->delete();

        return back()->with('status', 'Property removed from collection.');
    }

    public function toggleQuickSave(Request $request, Property $property): RedirectResponse
    {
        $user = $request->user();
        $neighborhood = $property->location ?: 'Saved Places';

        $collection = $user->wishlistCollections()
            ->where('neighborhood', $neighborhood)
            ->first();

        if (! $collection) {
            $collection = $user->wishlistCollections()->create([
                'name' => $neighborhood . ' Favorites',
                'neighborhood' => $neighborhood,
            ]);
        }

        $existing = $collection->items()->where('property_id', $property->id)->first();
        if ($existing) {
            $existing->delete();
            $message = 'Removed from "' . $collection->name . '".';
        } else {
            $collection->items()->create([
                'property_id' => $property->id,
                'priority' => 2,
            ]);
            $message = 'Saved to "' . $collection->name . '".';
        }

        return back()->with('status', $message);
    }

    public function shared(string $token): View
    {
        $collection = WishlistCollection::query()
            ->where('share_token', $token)
            ->where('is_public', true)
            ->with(['items.property.host', 'user'])
            ->firstOrFail();

        return view('wishlists.show', [
            'collection' => $collection,
            'isOwner' => Auth::check() && (int) $collection->user_id === (int) Auth::id(),
        ]);
    }
}
