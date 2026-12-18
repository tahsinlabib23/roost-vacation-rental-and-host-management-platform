<?php

namespace App\Http\Controllers\CheckIn;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateCheckInGuideRequest;
use App\Models\Property;
use App\Services\CheckInGuideService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class HostCheckInGuideController extends Controller
{
    public function edit(Property $property): View
    {
        Gate::authorize('manageCheckInGuide', $property);

        return view('check-in.edit', ['property' => $property, 'guide' => $property->checkInGuide]);
    }

    public function update(UpdateCheckInGuideRequest $request, Property $property, CheckInGuideService $service): RedirectResponse
    {
        $service->save($property, $request->validated());

        return redirect()->route('properties.check-in-guide.edit', $property)
            ->with('status', 'Your check-in guide has been saved.');
    }
}
