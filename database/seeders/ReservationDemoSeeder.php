<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Property;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * F5 demo: one reservation in each state a host needs to act on or look back at.
 * Safe to rerun: past examples are never reset, and a new request is added only
 * when Sadia has none waiting.
 */
class ReservationDemoSeeder extends Seeder
{
    public function run(): void
    {
        // Creates the F4 host, places and coupons, and refuses to run outside local/testing.
        $this->call(BookingDemoSeeder::class);

        DB::transaction(function (): void {
            $host = User::query()->where('email', 'f4.host1@example.test')->sole();
            $studio = $host->properties()->where('title', 'Shapla Garden Studio')->sole();
            $house = $host->properties()->where('title', 'Jamuna Riverside House')->sole();
            $otherHost = $this->user('f5.host2@example.test', 'Kamal Uddin', 'host');
            $cottage = Property::query()->firstOrCreate(['host_id' => $otherHost->id, 'title' => 'Padma View Cottage'], [
                'description' => 'A quiet riverside cottage.', 'location' => 'Rajshahi',
                'nightly_rate' => 5200, 'guest_capacity' => 4, 'status' => 'published',
            ]);
            $sadia = $this->user('f5.guest1@example.test', 'Sadia Noor', 'guest');
            $imtiaz = $this->user('f5.guest2@example.test', 'Imtiaz Hasan', 'guest');

            $this->review($this->pastStay(1, $cottage, $sadia, 'completed', -60), 5, 'Sadia was friendly, clear about arrival times and left the cottage spotless.');
            $this->review($this->pastStay(2, $studio, $sadia, 'completed', -35), 4, 'A considerate guest. Checked out a little late but told us in advance.');

            // Check-out has passed: ready for "Mark completed".
            $this->pastStay(3, $studio, $imtiaz, 'confirmed', -1);
            $this->pastStay(4, $house, $imtiaz, 'completed', -8);
            $this->pastStay(5, $house, $imtiaz, 'rejected', -15, [
                'confirmed_at' => null,
                'decline_reason' => 'We are repairing the veranda that week and cannot host safely.',
            ]);

            $this->pendingRequest($house, $sadia);
        });
    }

    private function user(string $email, string $name, string $role): User
    {
        return User::query()->firstOrCreate(['email' => $email], [
            'name' => $name, 'role' => $role, 'password' => 'RoostDemo123!',
        ]);
    }

    /** The fixed creation time identifies each example when the seeder runs again. */
    private function pastStay(int $number, Property $property, User $guest, string $status, int $checkOutOffset, array $extra = []): Booking
    {
        $requestedAt = sprintf('2026-02-%02d 09:00:00', $number);

        return Booking::query()->firstOrCreate([
            'property_id' => $property->id, 'guest_id' => $guest->id, 'created_at' => $requestedAt,
        ], [
            'check_in' => today()->addDays($checkOutOffset - 3),
            'check_out' => today()->addDays($checkOutOffset),
            'guest_count' => 2,
            'subtotal' => $property->nightly_rate * 3,
            'total_amount' => $property->nightly_rate * 3,
            'status' => $status,
            'confirmed_at' => $requestedAt,
            'decided_at' => $property->instant_book ? null : $requestedAt,
            ...$extra,
        ]);
    }

    private function review(Booking $booking, int $rating, string $text): void
    {
        $booking->reviews()->firstOrCreate(['reviewer_id' => $booking->property->host_id], [
            'property_id' => $booking->property_id, 'reviewee_id' => $booking->guest_id,
            'reviewer_role' => 'host', 'guest_rating' => $rating, 'guest_review' => $text,
        ]);
    }

    private function pendingRequest(Property $property, User $guest): void
    {
        $bookings = app(BookingService::class);
        $bookings->expireOverdueRequests($property);

        if ($property->bookings()->where('guest_id', $guest->id)->where('status', 'pending')->exists()) {
            return;
        }

        // The first free three nights, so bookings you made by hand are not in the way.
        for ($start = 30; $start < 120; $start += 3) {
            $stay = [
                'check_in' => today()->addDays($start)->toDateString(),
                'check_out' => today()->addDays($start + 3)->toDateString(),
                'guest_count' => 3,
                'coupon_code' => 'REQUEST10',
                'guest_message' => 'Hello! We are a family of three. Could we arrive around 5 PM?',
            ];
            $price = $bookings->price($guest, $property, $stay);

            if ($price['stay']['available']) {
                // After several approvals the coupon reaches its limit; book without it then.
                $stay['coupon_code'] = $price['discount']['eligible'] ? 'REQUEST10' : null;
                $bookings->book($guest, $property->refresh(), $stay);

                return;
            }
        }
    }
}
