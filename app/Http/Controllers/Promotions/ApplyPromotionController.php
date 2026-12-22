<?php

namespace App\Http\Controllers\Promotions;

use App\Http\Controllers\Controller;
use App\Http\Requests\Promotions\ApplyPromotionRequest;
use App\Models\Property;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;

class ApplyPromotionController extends Controller
{
    public function __invoke(
        ApplyPromotionRequest $request,
        BookingService $bookings,
    ): RedirectResponse {
        $validated = $request->validated();
        $property = Property::query()
            ->where('status', 'published')
            ->findOrFail($validated['property_id']);
        ['stay' => $stay, 'discount' => $result] = $bookings->price($request->user(), $property, $validated);

        if (! $stay['available']) {
            return redirect()
                ->route('discount-preview.index', ['property_id' => $property->id])
                ->withInput($validated)
                ->withErrors(['check_in' => 'Some of these nights are no longer available. Please choose other dates.']);
        }

        return redirect()
            ->route('discount-preview.index', ['property_id' => $property->id])
            ->withInput($validated)
            ->with('guest_promotion_preview', [
                'eligible' => $result['eligible'],
                'promotion_name' => $result['promotion']?->name,
                'promotion_code' => $result['promotion']?->code,
                'nights' => $result['nights'],
                'original_amount' => $result['original_amount'],
                'discount_amount' => $result['discount_amount'],
                'final_amount' => $result['final_amount'],
                'explanation' => $result['explanation'],
            ]);
    }
}
