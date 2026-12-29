<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\PromotionRedemption;
use App\Models\Property;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(
        private PropertyPricingService $pricing,
        private DiscountCalculator $discounts,
        private AccessCodeService $accessCodes,
        private TurnoverService $turnovers,
    ) {}

    /**
     * Price a stay without saving anything. Used by the live breakdown and by book().
     *
     * @param  array{check_in: string, check_out: string, coupon_code?: string|null}  $data
     * @return array{stay: array<string, mixed>, discount: array<string, mixed>}
     */
    public function price(User $guest, Property $property, array $data): array
    {
        $checkIn = CarbonImmutable::createFromFormat('!Y-m-d', $data['check_in']);
        $checkOut = CarbonImmutable::createFromFormat('!Y-m-d', $data['check_out']);
        $stay = $this->pricing->quote($property, $checkIn, $checkOut);

        return [
            'stay' => $stay,
            'discount' => $this->discounts->calculate(
                guest: $guest,
                property: $property,
                checkIn: $checkIn,
                checkOut: $checkOut,
                baseSubtotal: $stay['nightly_subtotal'],
                couponCode: $data['coupon_code'] ?? null,
            ),
        ];
    }

    /**
     * Create a confirmed booking (Instant Book) or a pending request.
     */
    public function book(User $guest, Property $property, array $data): Booking
    {
        return DB::transaction(function () use ($guest, $property, $data): Booking {
            // This lock must be the first query: it makes guests booking the same
            // property take turns, so each one sees the bookings made before it.
            $property = Property::query()->lockForUpdate()->findOrFail($property->id);

            if ($property->status !== 'published') {
                $this->fail('check_in', 'This place is no longer available to book.');
            }

            Gate::forUser($guest)->authorize('create', [Booking::class, $property]);

            if ((int) $data['guest_count'] > $property->guest_capacity) {
                $this->fail('guest_count', "This place hosts up to {$property->guest_capacity} guests.");
            }

            // Gives back coupons held by unanswered requests before limits are checked.
            $this->expireOverdueRequests($property);

            ['stay' => $stay, 'discount' => $discount] = $this->price($guest, $property, $data);

            if (! $stay['available']) {
                if (! ($stay['meets_minimum_stay'] ?? true) && ($stay['unavailable_dates'] ?? []) === []) {
                    $this->fail('check_out', $stay['minimum_stay_message']);
                }

                $this->fail('check_in', 'Some of these nights are no longer available. Please choose other dates.');
            }

            // Never charge full price when the guest expected their coupon to work.
            if (filled($data['coupon_code'] ?? null) && ! $discount['eligible']) {
                $this->fail('coupon_code', $discount['explanation']);
            }

            $booking = $property->bookings()->create([
                'guest_id' => $guest->id,
                'check_in' => $stay['check_in'],
                'check_out' => $stay['check_out'],
                'guest_count' => $data['guest_count'],
                'subtotal' => $discount['original_amount'],
                'discount_amount' => $discount['discount_amount'],
                'total_amount' => $discount['final_amount'],
                'guest_message' => $data['guest_message'] ?? null,
                ...$this->initialState($property, $stay['check_in']),
            ]);

            if ($discount['promotion'] !== null) {
                $booking->promotionRedemption()->create([
                    'promotion_id' => $discount['promotion']->id,
                    'guest_id' => $guest->id,
                    'original_amount' => $discount['original_amount'],
                    'discount_amount' => $discount['discount_amount'],
                    'final_amount' => $discount['final_amount'],
                    'redeemed_at' => now(),
                ]);
            }

            if ($booking->status === Booking::STATUS_CONFIRMED) {
                $this->accessCodes->provisionForBooking($booking);
                $this->turnovers->scheduleForBooking($booking);
            }

            return $booking;
        }, 3);
    }

    /**
     * Cancel unanswered requests whose deadline has passed and release their coupons.
     */
    public function expireOverdueRequests(?Property $property = null, ?User $host = null): int
    {
        $ids = Booking::query()
            ->overdueRequests()
            ->when($property, fn (Builder $query) => $query->where('property_id', $property->id))
            ->when($host, fn (Builder $query) => $query
                ->whereHas('property', fn (Builder $query) => $query->where('host_id', $host->id)))
            ->pluck('id');

        return $ids->filter(fn (int $id): bool => DB::transaction(function () use ($id): bool {
            // Rechecked here in case the host answered a moment ago.
            $expired = Booking::query()->whereKey($id)->overdueRequests()
                ->update([
                    'status' => Booking::STATUS_CANCELLED,
                    'cancellation_type' => Booking::CANCELLATION_EXPIRED,
                ]) === 1;

            if ($expired) {
                PromotionRedemption::query()->where('booking_id', $id)->delete();
            }

            return $expired;
        }))->count();
    }

    /**
     * @return array{status: string, confirmed_at: CarbonImmutable|null, expires_at: CarbonImmutable|null}
     */
    private function initialState(Property $property, string $checkIn): array
    {
        $now = CarbonImmutable::now();

        if ($property->instant_book) {
            return ['status' => Booking::STATUS_CONFIRMED, 'confirmed_at' => $now, 'expires_at' => null];
        }

        $arrival = $property->checkInAt($checkIn);

        if ($arrival->lte($now)) {
            $this->fail('check_in', 'It is too late to request a stay starting today. Please choose a later date.');
        }

        return [
            'status' => Booking::STATUS_PENDING,
            'confirmed_at' => null,
            'expires_at' => $now->addHours(config('booking.request_expiry_hours'))->min($arrival),
        ];
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
