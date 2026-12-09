<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Property;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReviewDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Review demo data is only available in local and testing environments.');
        }

        DB::transaction(function (): void {
            $host = $this->user('f10.host1@example.test', 'Ayesha Rahman', 'host');
            $otherHost = $this->user('f10.host2@example.test', 'Farhan Islam', 'host');
            $guest = $this->user('f10.guest1@example.test', 'Risto Roy', 'guest');
            $otherGuest = $this->user('f10.guest2@example.test', 'Nabila Chowdhury', 'guest');
            $testGuest = $this->user('f10.guest3@example.test', 'Samira Ahmed', 'guest');
            $reviewGuest = $this->user('f10.guest4@example.test', 'Tanvir Hasan', 'guest');
            $villa = $this->property($host, 'Lakeview Villa', 'Gulshan, Dhaka');
            $cottage = $this->property($host, 'Riverside Cottage', 'Savar, Dhaka');
            $lodge = $this->property($otherHost, 'Hill Lodge', 'Bandarban');

            $both = $this->booking(1, $villa, $guest, 'completed', -8);
            $this->guestReview($both, $host, 5, 4);
            $this->hostReview($both, $host);
            $oneSided = $this->booking(2, $cottage, $otherGuest, 'completed', -5);
            $this->guestReview($oneSided, $host, 3, 5);

            $this->booking(3, $villa, $guest, 'completed', -2);
            $this->booking(4, $lodge, $guest, 'completed', -3);
            $this->booking(5, $villa, $guest, 'completed', -60);
            $this->booking(6, $villa, $guest, 'confirmed', 7);
            $this->booking(7, $cottage, $otherGuest, 'pending', -1);
            $this->booking(8, $cottage, $guest, 'cancelled', -4);

            // Leave completed stays for both original guests and both hosts to review manually.
            $this->booking(9, $villa, $guest, 'completed', -1);
            $this->booking(10, $lodge, $guest, 'completed', -1);
            $this->booking(11, $cottage, $otherGuest, 'completed', -2);
            $this->booking(12, $lodge, $otherGuest, 'completed', -2);

            // Separate stays for desktop testing, without consuming those reserved above.
            $this->booking(13, $villa, $testGuest, 'completed', -4);
            $this->booking(14, $lodge, $testGuest, 'completed', -5);
            foreach ([[15, $cottage, $host], [16, $lodge, $otherHost]] as [$scenario, $place, $owner]) {
                $sample = $this->booking($scenario, $place, $reviewGuest, 'completed', -6);
                $this->guestReview($sample, $owner, 4, 5);
                $this->hostReview($sample, $owner);
            }

            // Demonstrate reviews against existing F6 hosts too, when their listings exist.
            foreach (['f6.host1@example.test', 'f6.host2@example.test'] as $index => $email) {
                $existingHost = User::query()->where('email', $email)->where('role', 'host')->first();
                $place = $existingHost?->properties()->where('status', 'published')->orderBy('id')->first();
                if ($place) {
                    $sample = $this->booking(17 + $index * 2, $place, $reviewGuest, 'completed', -7);
                    $this->guestReview($sample, $existingHost, 5, 4);
                    $this->hostReview($sample, $existingHost);
                    $this->booking(18 + $index * 2, $place, $otherGuest, 'completed', -3);
                }
            }
            $this->booking(21, $villa, $testGuest, 'completed', -60);
            $this->booking(22, $villa, $testGuest, 'pending', -1);
            $this->booking(23, $villa, $testGuest, 'cancelled', -2);
            $this->booking(24, $villa, $testGuest, 'confirmed', 7);
        });
    }

    private function user(string $email, string $name, string $role): User
    {
        $user = User::query()->firstOrCreate(['email' => $email], [
            'name' => $name, 'role' => $role, 'password' => 'RoostDemo123!',
        ]);
        if ($user->role !== $role) {
            throw new RuntimeException('The F10 demo email is already assigned to another role.');
        }

        return $user;
    }

    private function property(User $host, string $title, string $location): Property
    {
        // Rename earlier demo listings in place, keeping their bookings and reviews.
        $legacy = $host->properties()->where('title', 'F10 '.$title)->first();
        if ($legacy) {
            $legacy->update(['title' => $title]);
            return $legacy;
        }
        return Property::query()->firstOrCreate(['host_id' => $host->id, 'title' => $title], [
            'description' => 'Sample property for demonstrating post-stay reviews.',
            'location' => $location, 'nightly_rate' => 5000, 'guest_capacity' => 4, 'status' => 'published',
        ]);
    }

    private function booking(int $scenario, Property $property, User $guest, string $status, int $checkoutOffset): Booking
    {
        // Fixed creation timestamps identify scenarios even when the seeder runs on another day.
        // Existing bookings and user-written reviews are deliberately preserved.
        return Booking::query()->firstOrCreate([
            'property_id' => $property->id,
            'guest_id' => $guest->id,
            'created_at' => sprintf('2026-01-%02d 00:00:00', $scenario),
        ], [
            'check_in' => today()->addDays($checkoutOffset - 3),
            'check_out' => today()->addDays($checkoutOffset),
            'guest_count' => 1, 'total_amount' => 15000, 'status' => $status,
        ]);
    }

    private function guestReview(Booking $booking, User $host, int $hostRating, int $propertyRating): void
    {
        Review::query()->firstOrCreate(['booking_id' => $booking->id, 'reviewer_id' => $booking->guest_id], [
            'property_id' => $booking->property_id, 'reviewee_id' => $host->id, 'reviewer_role' => 'guest',
            'host_rating' => $hostRating,
            'host_review' => $hostRating === 5 ? 'The host was welcoming and helpful throughout the stay.' : 'Communication was useful, although responses could be quicker.',
            'property_rating' => $propertyRating,
            'property_review' => $propertyRating === 5 ? 'A peaceful, comfortable place. Everything was as described.' : 'A comfortable stay with a lovely view. A few details could improve.',
        ]);
    }

    private function hostReview(Booking $booking, User $host): void
    {
        Review::query()->firstOrCreate(['booking_id' => $booking->id, 'reviewer_id' => $host->id], [
            'property_id' => $booking->property_id, 'reviewee_id' => $booking->guest_id, 'reviewer_role' => 'host',
            'guest_rating' => 5, 'guest_review' => 'A respectful guest who communicated clearly and left the place tidy.',
        ]);
    }
}
