<?php

namespace Tests\Feature\Bookings;

use App\Models\Booking;
use App\Models\Promotion;
use App\Models\Property;
use App\Models\User;

trait BuildsBookingFixtures
{
    private function user(string $role, string $name = 'Test'): User
    {
        return User::query()->create([
            'name' => "$name $role",
            'email' => str($name)->slug()."-$role@example.test",
            'role' => $role,
            'password' => 'Booking-password-123',
        ]);
    }

    private function property(User $host, array $overrides = []): Property
    {
        return Property::query()->create([
            'host_id' => $host->id,
            'title' => 'Test Cottage',
            'location' => 'Dhaka',
            'nightly_rate' => 5000,
            'guest_capacity' => 4,
            'status' => 'published',
            'instant_book' => false,
            ...$overrides,
        ]);
    }

    private function coupon(Property $property, array $overrides = []): Promotion
    {
        return Promotion::query()->create([
            'host_id' => $property->host_id,
            'property_id' => $property->id,
            'name' => 'Ten percent off',
            'code' => 'SAVE10',
            'promotion_type' => Promotion::TYPE_GENERAL,
            'application_method' => Promotion::METHOD_CODE,
            'discount_type' => Promotion::DISCOUNT_PERCENTAGE,
            'discount_value' => 10,
            'status' => Promotion::STATUS_ACTIVE,
            ...$overrides,
        ]);
    }

    /** A three-night stay starting in $startsIn days. */
    private function stay(int $startsIn = 5, array $overrides = []): array
    {
        return [
            'check_in' => today()->addDays($startsIn)->toDateString(),
            'check_out' => today()->addDays($startsIn + 3)->toDateString(),
            'guest_count' => 2,
            ...$overrides,
        ];
    }

    private function book(User $guest, Property $property, array $stay)
    {
        return $this->actingAs($guest)
            ->from(route('properties.show', $property))
            ->post(route('properties.bookings.store', $property), $stay);
    }

    private function onlyBooking(): Booking
    {
        return Booking::query()->sole();
    }
}
