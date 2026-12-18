<?php

namespace App\Services;

use App\Models\Property;
use App\Models\PropertyCheckInGuide;
use Illuminate\Support\Facades\DB;

class CheckInGuideService
{
    public function __construct(private AccessCodeService $accessCodes) {}

    public function save(Property $property, array $data): PropertyCheckInGuide
    {
        return DB::transaction(function () use ($property, $data): PropertyCheckInGuide {
            // Waits for any booking in progress, so its code gets the new times too.
            $property = Property::query()->lockForUpdate()->findOrFail($property->id);
            $guide = $property->checkInGuide()->updateOrCreate([], $data);
            $this->accessCodes->refreshWindows($property->setRelation('checkInGuide', $guide));

            return $guide;
        }, 3);
    }
}
