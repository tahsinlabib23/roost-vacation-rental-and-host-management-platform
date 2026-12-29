<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePropertyCalendarRequest;
use App\Models\Property;
use App\Services\PropertyPricingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PropertyCalendarController extends Controller
{
    public function show(Request $request, Property $property, PropertyPricingService $pricing): View
    {
        Gate::authorize('updateCalendar', $property);

        $monthKey = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ])['month'] ?? now()->format('Y-m');
        $month = CarbonImmutable::createFromFormat('!Y-m', $monthKey);
        $calendar = $pricing->calendarForMonth($property, $month);
        $today = CarbonImmutable::today();

        return view('properties.calendar', [
            'property' => $property,
            'monthStart' => $calendar['month'],
            'days' => $calendar['days'],
            'today' => $today,
            'baseNightlyRate' => (float) $property->nightly_rate,
            'baseMinimumNights' => max(1, (int) ($property->minimum_nights ?? 1)),
        ]);
    }

    public function update(UpdatePropertyCalendarRequest $request, Property $property): RedirectResponse
    {
        Gate::authorize('updateCalendar', $property);
        $data = $request->validated();
        $start = CarbonImmutable::createFromFormat('!Y-m-d', $data['start_date']);
        $end = CarbonImmutable::createFromFormat('!Y-m-d', $data['end_date']);

        $clearNightlyRate = $data['clear_nightly_rate'] ?? false;
        $clearMinimumNights = $data['clear_minimum_nights'] ?? false;

        DB::transaction(function () use ($property, $data, $start, $end, $clearNightlyRate, $clearMinimumNights): void {
            for ($date = $start; $date->lte($end); $date = $date->addDay()) {
                $calendarDay = $property->calendarDays()->firstOrNew([
                    'calendar_date' => $date->toDateString(),
                ]);

                if (!$calendarDay->exists) {
                    $calendarDay->is_available = true;
                }

                if (($data['availability'] ?? null) === 'blocked') {
                    $calendarDay->is_available = false;
                    $calendarDay->block_reason = $data['block_reason'] ?? null;
                } elseif (($data['availability'] ?? null) === 'available') {
                    $calendarDay->is_available = true;
                    $calendarDay->block_reason = null;
                }

                if ($clearNightlyRate) {
                    $calendarDay->nightly_rate = null;
                } elseif (!empty($data['nightly_rate'])) {
                    $calendarDay->nightly_rate = $data['nightly_rate'];
                }

                if ($clearMinimumNights) {
                    $calendarDay->minimum_nights = null;
                } elseif (!empty($data['minimum_nights'])) {
                    $calendarDay->minimum_nights = (int) $data['minimum_nights'];
                }

                $calendarDay->save();
            }
        });

        return redirect()
            ->route('properties.calendar.show', [
                'property' => $property,
                'month' => $start->format('Y-m'),
            ])
            ->with('status', 'Availability, nightly prices, and minimum stay rules were updated.');
    }

    public function updateMinimumStay(Request $request, Property $property): RedirectResponse
    {
        Gate::authorize('updateCalendar', $property);

        $validated = $request->validate([
            'minimum_nights' => ['required', 'integer', 'min:1', 'max:'.config('booking.max_nights', 60)],
        ]);

        $property->update(['minimum_nights' => (int) $validated['minimum_nights']]);

        return redirect()
            ->route('properties.calendar.show', ['property' => $property])
            ->with('status', 'Default minimum stay updated to '.$property->minimum_nights.' '.($property->minimum_nights === 1 ? 'night.' : 'nights.'));
    }

    public function quote(Request $request, Property $property, PropertyPricingService $pricing): JsonResponse
    {
        Gate::authorize('viewCalendar', $property);

        $validated = $request->validate([
            'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
        ]);
        $checkIn = CarbonImmutable::createFromFormat('!Y-m-d', $validated['check_in']);
        $checkOut = CarbonImmutable::createFromFormat('!Y-m-d', $validated['check_out']);

        if ($checkIn->diffInDays($checkOut) > 60) {
            return response()->json(['message' => 'Choose a stay of 60 nights or fewer.'], 422);
        }

        return response()->json($pricing->quote($property, $checkIn, $checkOut));
    }
}
