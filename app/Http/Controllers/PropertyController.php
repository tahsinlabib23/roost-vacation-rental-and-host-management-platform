<?php

namespace App\Http\Controllers;

use App\Http\Requests\PropertyListingRequest;
use App\Models\AmenityCategory;
use App\Models\Property;
use App\Services\CancellationPolicyDetails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class PropertyController extends Controller
{
    public function create(): View
    {
        Gate::authorize('create', Property::class);

        return view('properties.create', $this->formData(new Property()));
    }

    public function store(PropertyListingRequest $request): RedirectResponse
    {
        $property = new Property();
        $this->saveListing($property, $request, $request->validated());

        return redirect()->route('properties.edit', $property)->with(
            'status',
            $property->status === 'published'
                ? 'Your property is now published.'
                : 'Your property draft has been saved.'
        );
    }

    public function edit(Property $property): View
    {
        Gate::authorize('update', $property);
        $property->load(['rooms.beds', 'photos', 'amenities']);

        return view('properties.edit', $this->formData($property));
    }

    public function update(PropertyListingRequest $request, Property $property): RedirectResponse
    {
        $this->saveListing($property, $request, $request->validated());

        return redirect()->route('properties.edit', $property)->with(
            'status',
            $property->status === 'published'
                ? 'Your property listing has been updated.'
                : 'Your property draft has been updated.'
        );
    }

    private function formData(Property $property): array
    {
        return [
            'property' => $property,
            'amenityCategories' => AmenityCategory::query()
                ->active()
                ->whereHas('activeAmenities')
                ->with('activeAmenities')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'roomTypes' => config('property_setup.room_types'),
            'bedTypes' => config('property_setup.bed_types'),
            'maxPhotos' => config('property_setup.max_photos'),
            'geoPresets' => config('geo.presets', []),
            'cancellationPolicies' => collect(config('cancellation.policies'))
                ->map(fn ($terms) => app(CancellationPolicyDetails::class)->describe($terms)),
        ];
    }

    private function saveListing(Property $property, PropertyListingRequest $request, array $validated): void
    {
        $intent = $validated['intent'];
        $rooms = $this->completeRooms($validated['rooms'] ?? []);
        $uploadedPhotos = $validated['photos'] ?? [];
        $altTexts = $validated['photo_alt_texts'] ?? [];
        $removePhotoIds = $validated['remove_photos'] ?? [];
        $selectedAmenityIds = array_map('intval', $validated['amenities'] ?? []);
        $newPaths = [];
        $removedPhotos = new Collection();

        try {
            DB::transaction(function () use (
                $property,
                $request,
                $validated,
                $intent,
                $rooms,
                $uploadedPhotos,
                $altTexts,
                $removePhotoIds,
                $selectedAmenityIds,
                &$newPaths,
                &$removedPhotos,
            ): void {
                if (! $property->exists) {
                    $property->host_id = $request->user()->id;
                }

                $property->fill(Arr::only($validated, [
                    'title',
                    'description',
                    'location',
                    'latitude',
                    'longitude',
                    'nightly_rate',
                    'guest_capacity',
                    'minimum_nights',
                    'instant_book',
                    'cancellation_policy',
                ]));

                if ($property->minimum_nights === null || $property->minimum_nights < 1) {
                    $property->minimum_nights = 1;
                }

                if ($intent === 'publish') {
                    $property->status = 'published';
                } elseif ($intent === 'draft') {
                    $property->status = 'draft';
                }

                $property->save();

                $inactiveAmenityIds = $property->amenities()
                    ->where(function ($query): void {
                        $query->where('amenities.is_active', false)
                            ->orWhereHas('category', fn ($categoryQuery) => $categoryQuery->where('is_active', false));
                    })
                    ->pluck('amenities.id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $property->amenities()->sync(array_values(array_unique([
                    ...$selectedAmenityIds,
                    ...$inactiveAmenityIds,
                ])));

                $property->rooms()->delete();

                foreach ($rooms as $roomIndex => $roomData) {
                    $room = $property->rooms()->create([
                        'name' => $roomData['name'],
                        'room_type' => $roomData['room_type'],
                        'sort_order' => $roomIndex,
                    ]);

                    $room->beds()->createMany(collect($roomData['beds'])
                        ->values()
                        ->map(fn (array $bed, int $index): array => [
                            'bed_type' => $bed['bed_type'],
                            'quantity' => (int) $bed['quantity'],
                            'sort_order' => $index,
                        ])
                        ->all());
                }

                if ($removePhotoIds !== []) {
                    $removedPhotos = $property->photos()->whereIn('id', $removePhotoIds)->get();
                    $property->photos()->whereIn('id', $removePhotoIds)->delete();
                }

                $nextPhotoOrder = (int) $property->photos()->max('sort_order') + 1;

                foreach ($uploadedPhotos as $index => $photoFile) {
                    $path = $photoFile->store((string) $property->id, 'property_photos');

                    if (! is_string($path)) {
                        throw new RuntimeException('The property photo could not be stored.');
                    }

                    $newPaths[] = $path;
                    $property->photos()->create([
                        'path' => $path,
                        'alt_text' => filled($altTexts[$index] ?? null) ? trim($altTexts[$index]) : null,
                        'sort_order' => $nextPhotoOrder++,
                    ]);
                }

                if ($uploadedPhotos !== [] || $removePhotoIds !== []) {
                    $coverPhoto = $property->photos()->first();
                    $property->forceFill([
                        'cover_image_url' => $coverPhoto
                            ? Storage::disk('property_photos')->url($coverPhoto->path)
                            : null,
                    ])->save();
                }
            });
        } catch (Throwable $exception) {
            if ($newPaths !== []) {
                Storage::disk('property_photos')->delete($newPaths);
            }

            throw $exception;
        }

        if ($removedPhotos->isNotEmpty()) {
            Storage::disk('property_photos')->delete($removedPhotos->pluck('path')->all());
        }
    }

    private function completeRooms(array $rooms): array
    {
        return collect($rooms)
            ->filter(fn ($room): bool => is_array($room)
                && filled($room['name'] ?? null)
                && filled($room['room_type'] ?? null)
                && is_array($room['beds'] ?? null))
            ->map(function (array $room): array {
                $beds = collect($room['beds'])
                    ->filter(fn ($bed): bool => is_array($bed)
                        && filled($bed['bed_type'] ?? null)
                        && is_numeric($bed['quantity'] ?? null)
                        && (int) $bed['quantity'] > 0)
                    ->map(fn (array $bed): array => [
                        'bed_type' => $bed['bed_type'],
                        'quantity' => (int) $bed['quantity'],
                    ])
                    ->values()
                    ->all();

                return [
                    'name' => trim($room['name']),
                    'room_type' => $room['room_type'],
                    'beds' => $beds,
                ];
            })
            ->filter(fn (array $room): bool => $room['beds'] !== [])
            ->values()
            ->all();
    }
}
