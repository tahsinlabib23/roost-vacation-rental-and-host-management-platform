<?php

namespace App\Http\Controllers\Promotions;

use App\Http\Controllers\Controller;
use App\Http\Requests\Promotions\ApplyPromotionRequest;
use App\Models\Property;
use App\Services\DiscountCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;

class ApplyPromotionController extends Controller
{
    public function __invoke(
        ApplyPromotionRequest $request,
        DiscountCalculator $calculator,
    ): RedirectResponse {
        $validated = $request->validated();
        $property = Property::query()
            ->where('status', 'published')
            ->findOrFail($validated['property_id']);
        $checkIn = CarbonImmutable::parse($validated['check_in'])->startOfDay();
        $checkOut = CarbonImmutable::parse($validated['check_out'])->startOfDay();
        $nights = (int) $checkIn->diffInDays($checkOut);
        $baseSubtotal = round((float) $property->nightly_rate * $nights, 2);
        $result = $calculator->calculate(
            guest: $request->user(),
            property: $property,
            checkIn: $checkIn,
            checkOut: $checkOut,
            baseSubtotal: $baseSubtotal,
            couponCode: $validated['coupon_code'] ?? null,
        );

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
