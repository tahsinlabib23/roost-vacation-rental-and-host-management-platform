<?php

namespace App\Http\Controllers\Promotions;

use App\Http\Controllers\Controller;
use App\Http\Requests\Promotions\PreviewPromotionRequest;
use App\Models\Promotion;
use App\Models\User;
use App\Services\DiscountCalculator;
use Illuminate\Http\RedirectResponse;

class PromotionPreviewController extends Controller
{
    public function __invoke(
        PreviewPromotionRequest $request,
        Promotion $promotion,
        DiscountCalculator $calculator,
    ): RedirectResponse {
        $validated = $request->validated();
        $sampleGuest = new User(['role' => 'guest']);
        $result = $calculator->calculate(
            guest: $sampleGuest,
            property: $promotion->property,
            checkIn: $validated['check_in'],
            checkOut: $validated['check_out'],
            baseSubtotal: $validated['base_subtotal'],
            couponCode: $promotion->application_method === Promotion::METHOD_CODE
                ? $promotion->code
                : null,
        );

        return redirect()
            ->route('promotions.show', $promotion)
            ->withInput()
            ->with('promotion_preview', [
                'eligible' => $result['eligible'],
                'promotion_name' => $result['promotion']?->name,
                'nights' => $result['nights'],
                'original_amount' => $result['original_amount'],
                'discount_amount' => $result['discount_amount'],
                'final_amount' => $result['final_amount'],
                'explanation' => $result['explanation'],
            ]);
    }
}
