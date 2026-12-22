<?php

namespace App\Services;

use App\Models\Promotion;
use App\Models\Property;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class DiscountCalculator
{
    /**
     * @return array{
     *     eligible: bool,
     *     promotion: Promotion|null,
     *     nights: int,
     *     original_amount: float,
     *     discount_amount: float,
     *     final_amount: float,
     *     explanation: string
     * }
     */
    public function calculate(
        User $guest,
        Property $property,
        CarbonInterface|string $checkIn,
        CarbonInterface|string $checkOut,
        float|int|string $baseSubtotal,
        ?string $couponCode = null,
    ): array {
        $checkInDate = $this->date($checkIn);
        $checkOutDate = $this->date($checkOut);
        $subtotal = round((float) $baseSubtotal, 2);

        if ($guest->role !== 'guest') {
            throw new InvalidArgumentException('Discount previews require a guest account.');
        }

        if ($checkOutDate->lessThanOrEqualTo($checkInDate)) {
            throw new InvalidArgumentException('Check-out must be after check-in.');
        }

        if ($subtotal < 0) {
            throw new InvalidArgumentException('The base subtotal cannot be negative.');
        }

        $nights = (int) $checkInDate->diffInDays($checkOutDate);
        $normalizedCode = $this->normalizeCode($couponCode);
        $candidates = $this->automaticSeasonalCandidates($property);
        $couponFailure = null;

        if ($normalizedCode !== null) {
            $coupon = Promotion::query()->where('code', $normalizedCode)->first();

            if ($coupon === null) {
                $couponFailure = 'The coupon code was not found.';
            } else {
                $candidates->push($coupon);
            }
        }

        $best = null;
        $firstFailure = null;

        foreach ($candidates->unique('id') as $promotion) {
            $evaluation = $this->evaluate(
                $promotion,
                $guest,
                $property,
                $checkInDate,
                $checkOutDate,
                $nights,
                $subtotal,
                $normalizedCode,
            );

            if (! $evaluation['eligible']) {
                $firstFailure ??= $evaluation['explanation'];

                if ($promotion->code === $normalizedCode) {
                    $couponFailure = $evaluation['explanation'];
                }

                continue;
            }

            if ($best === null || $evaluation['discount_amount'] > $best['discount_amount']) {
                $best = $evaluation;
            }
        }

        if ($best === null) {
            return $this->result(
                promotion: null,
                nights: $nights,
                originalAmount: $subtotal,
                discountAmount: 0,
                explanation: $couponFailure
                    ?? $firstFailure
                    ?? 'No eligible promotion is available for this stay.',
            );
        }

        return $this->result(
            promotion: $best['promotion'],
            nights: $nights,
            originalAmount: $subtotal,
            discountAmount: $best['discount_amount'],
            explanation: $best['explanation'],
        );
    }

    private function automaticSeasonalCandidates(Property $property): Collection
    {
        return Promotion::query()
            ->active()
            ->forProperty($property->id)
            ->where('promotion_type', Promotion::TYPE_SEASONAL)
            ->where('application_method', Promotion::METHOD_AUTOMATIC)
            ->get();
    }

    /**
     * @return array{eligible: bool, promotion: Promotion, discount_amount: float, explanation: string}
     */
    private function evaluate(
        Promotion $promotion,
        User $guest,
        Property $property,
        CarbonImmutable $checkIn,
        CarbonImmutable $checkOut,
        int $nights,
        float $subtotal,
        ?string $couponCode,
    ): array {
        $failure = $this->ineligibilityReason(
            $promotion,
            $guest,
            $property,
            $checkIn,
            $checkOut,
            $nights,
            $subtotal,
            $couponCode,
        );

        if ($failure !== null) {
            return [
                'eligible' => false,
                'promotion' => $promotion,
                'discount_amount' => 0.0,
                'explanation' => $failure,
            ];
        }

        $discount = $promotion->discount_type === Promotion::DISCOUNT_PERCENTAGE
            ? $subtotal * ((float) $promotion->discount_value / 100)
            : (float) $promotion->discount_value;
        $discount = round(min(max($discount, 0), $subtotal), 2);

        return [
            'eligible' => true,
            'promotion' => $promotion,
            'discount_amount' => $discount,
            'explanation' => sprintf(
                '%s applied. You save %.2f.',
                $promotion->name,
                $discount,
            ),
        ];
    }

    private function ineligibilityReason(
        Promotion $promotion,
        User $guest,
        Property $property,
        CarbonImmutable $checkIn,
        CarbonImmutable $checkOut,
        int $nights,
        float $subtotal,
        ?string $couponCode,
    ): ?string {
        if ($promotion->status !== Promotion::STATUS_ACTIVE) {
            return 'This promotion is not active.';
        }

        if ($promotion->property_id !== $property->id || $promotion->host_id !== $property->host_id) {
            return 'This promotion does not apply to the selected property.';
        }

        if (
            $promotion->application_method === Promotion::METHOD_CODE
            && ($couponCode === null || $promotion->code !== $couponCode)
        ) {
            return 'The coupon code is invalid.';
        }

        if (
            $promotion->application_method === Promotion::METHOD_AUTOMATIC
            && $promotion->promotion_type !== Promotion::TYPE_SEASONAL
        ) {
            return 'This automatic promotion type is not supported.';
        }

        $now = CarbonImmutable::now();

        if ($promotion->starts_at !== null && $now->lessThan($promotion->starts_at)) {
            return 'This promotion is scheduled and is not active yet.';
        }

        if ($promotion->ends_at !== null && $now->greaterThan($promotion->ends_at)) {
            return 'This promotion has expired.';
        }

        if ($promotion->starts_at !== null && $checkIn->lessThan($this->date($promotion->starts_at))) {
            return 'The stay begins before this promotion period.';
        }

        if ($promotion->ends_at !== null && $checkOut->greaterThan($this->date($promotion->ends_at)->endOfDay())) {
            return 'The stay ends after this promotion period.';
        }

        $requiredNights = max(
            $promotion->minimum_nights,
            match ($promotion->promotion_type) {
                Promotion::TYPE_WEEKLY => Promotion::WEEKLY_MINIMUM_NIGHTS,
                Promotion::TYPE_MONTHLY => Promotion::MONTHLY_MINIMUM_NIGHTS,
                default => 1,
            },
        );

        if ($nights < $requiredNights) {
            return "This promotion requires at least {$requiredNights} nights.";
        }

        if ($subtotal < (float) $promotion->minimum_subtotal) {
            return sprintf(
                'This promotion requires a minimum subtotal of %.2f.',
                (float) $promotion->minimum_subtotal,
            );
        }

        if ($promotion->promotion_type === Promotion::TYPE_EARLY_BIRD) {
            $advanceDays = (int) CarbonImmutable::now()->startOfDay()->diffInDays($checkIn, false);
            $requiredAdvanceDays = (int) $promotion->minimum_advance_days;

            if ($advanceDays < $requiredAdvanceDays) {
                return "This promotion requires booking at least {$requiredAdvanceDays} days before check-in.";
            }
        }

        if (
            $promotion->usage_limit !== null
            && $promotion->redemptions()
                ->whereDoesntHave('booking', fn ($query) => $query->overdueRequests())
                ->count() >= $promotion->usage_limit
        ) {
            return 'This promotion has reached its total usage limit.';
        }

        if (
            $promotion->per_guest_limit !== null
            && $promotion->redemptions()
                ->where('guest_id', $guest->id)
                ->whereDoesntHave('booking', fn ($query) => $query->overdueRequests())
                ->count() >= $promotion->per_guest_limit
        ) {
            return 'You have reached the usage limit for this promotion.';
        }

        return null;
    }

    /**
     * @return array{
     *     eligible: bool,
     *     promotion: Promotion|null,
     *     nights: int,
     *     original_amount: float,
     *     discount_amount: float,
     *     final_amount: float,
     *     explanation: string
     * }
     */
    private function result(
        ?Promotion $promotion,
        int $nights,
        float $originalAmount,
        float $discountAmount,
        string $explanation,
    ): array {
        $discountAmount = round(min(max($discountAmount, 0), $originalAmount), 2);

        return [
            'eligible' => $promotion !== null,
            'promotion' => $promotion,
            'nights' => $nights,
            'original_amount' => round($originalAmount, 2),
            'discount_amount' => $discountAmount,
            'final_amount' => round(max(0, $originalAmount - $discountAmount), 2),
            'explanation' => $explanation,
        ];
    }

    private function normalizeCode(?string $couponCode): ?string
    {
        $couponCode = strtoupper(trim((string) $couponCode));

        return $couponCode === '' ? null : $couponCode;
    }

    private function date(CarbonInterface|string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date)->startOfDay();
    }
}
