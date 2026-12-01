<?php

namespace App\Http\Controllers\Promotions;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class GuestPromotionPreviewController extends Controller
{
    public function __invoke(Request $request): View
    {
        abort_unless($request->user()?->role === 'guest', 403);

        $properties = Property::query()
            ->where('status', 'published')
            ->with('host')
            ->orderBy('title')
            ->get();
        $requestedPropertyId = old('property_id', $request->integer('property_id'));
        $property = $requestedPropertyId
            ? $properties->firstWhere('id', (int) $requestedPropertyId)
            : null;
        $checkIn = old('check_in', '');
        $checkOut = old('check_out', '');

        return view('promotions.guest-preview', [
            'properties' => $properties,
            'property' => $property,
            'stay' => $this->staySummary($property, $checkIn, $checkOut),
            'preview' => session('guest_promotion_preview'),
        ]);
    }

    /**
     * @return array{check_in: string, check_out: string, nights: int|null, base_subtotal: float|null}
     */
    private function staySummary(?Property $property, string $checkIn, string $checkOut): array
    {
        $nights = null;
        $baseSubtotal = null;

        if ($property === null || $checkIn === '' || $checkOut === '') {
            return [
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'nights' => null,
                'base_subtotal' => null,
            ];
        }

        try {
            $arrival = CarbonImmutable::parse($checkIn)->startOfDay();
            $departure = CarbonImmutable::parse($checkOut)->startOfDay();

            if ($property !== null && $departure->greaterThan($arrival)) {
                $nights = (int) $arrival->diffInDays($departure);
                $baseSubtotal = round((float) $property->nightly_rate * $nights, 2);
            }
        } catch (Throwable) {
            // Validation errors are displayed by the form after redirect.
        }

        return [
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'nights' => $nights,
            'base_subtotal' => $baseSubtotal,
        ];
    }
}
