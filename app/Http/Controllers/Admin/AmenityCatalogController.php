<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Amenity;
use App\Models\AmenityCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AmenityCatalogController extends Controller
{
    public function index(): View
    {
        return view('admin.amenities.index', [
            'categories' => AmenityCategory::query()
                ->with(['amenities' => fn ($query) => $query->withCount('properties')])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);
        $slug = $this->uniqueSlug('amenity_categories', Str::slug($validated['name']));

        AmenityCategory::query()->create([
            ...$validated,
            'slug' => $slug,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => true,
        ]);

        return back()->with('status', 'Amenity category created.');
    }

    public function updateCategory(Request $request, AmenityCategory $amenityCategory): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);
        $slug = Str::slug($validated['name']);
        $validated['slug'] = $this->uniqueSlug('amenity_categories', $slug, $amenityCategory->id);
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        $amenityCategory->update($validated);

        return back()->with('status', 'Amenity category updated.');
    }

    public function toggleCategory(AmenityCategory $amenityCategory): RedirectResponse
    {
        $amenityCategory->update(['is_active' => ! $amenityCategory->is_active]);

        return back()->with(
            'status',
            $amenityCategory->is_active ? 'Category is available to hosts.' : 'Category hidden from new listings.'
        );
    }

    public function storeAmenity(Request $request, AmenityCategory $amenityCategory): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);

        $amenityCategory->amenities()->create([
            ...$validated,
            'slug' => $this->uniqueSlug('amenities', Str::slug($validated['name'])),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => true,
        ]);

        return back()->with('status', 'Catalog item created.');
    }

    public function updateAmenity(Request $request, Amenity $amenity): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);
        $validated['slug'] = $this->uniqueSlug('amenities', Str::slug($validated['name']), $amenity->id);
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        $amenity->update($validated);

        return back()->with('status', 'Catalog item updated.');
    }

    public function toggleAmenity(Amenity $amenity): RedirectResponse
    {
        $amenity->update(['is_active' => ! $amenity->is_active]);

        return back()->with(
            'status',
            $amenity->is_active ? 'Catalog item is available to hosts.' : 'Catalog item hidden from new listings.'
        );
    }

    private function uniqueSlug(string $table, string $slug, ?int $ignoreId = null): string
    {
        $slug = $slug !== '' ? $slug : Str::lower(Str::random(12));
        $candidate = $slug;
        $suffix = 2;

        while (DB::table($table)
            ->where('slug', $candidate)
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $candidate = $slug.'-'.$suffix++;
        }

        return $candidate;
    }
}
