<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Property;
use App\Models\Promotion;
use App\Models\User;
use App\Services\AccessCodeService;
use App\Services\BookingCancellationService;
use App\Services\TurnoverService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CancellationDemoSeeder extends Seeder
{
    public const SCENARIOS = [
        1 => 'Flexible / full refund', 2 => 'Flexible / no refund',
        3 => 'Moderate / full refund', 4 => 'Moderate / half refund',
        5 => 'Strict / half refund', 6 => 'Strict / no refund',
        7 => 'Pending / withdraw request', 8 => 'Saved cancellation history',
        9 => 'Completed / cancellation blocked', 10 => 'Rejected / cancellation blocked',
        11 => 'Expired request / cancellation blocked',
        12 => 'Backup flexible booking', 13 => 'Backup moderate booking', 14 => 'Backup strict booking',
        15 => 'Check-in passed / cancellation blocked', 16 => 'Pending request expired / cancellation blocked',
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Cancellation demo data is only available in local and testing environments.');
        }

        DB::transaction(function (): void {
            $host = $this->user('f13.host1@example.test', 'Nusrat Ahmed', 'host');
            $guest = $this->user('f13.guest1@example.test', 'Arman Rahman', 'guest');
            $otherGuest = $this->user('f13.guest2@example.test', 'Farhana Islam', 'guest');
            $flexible = $this->property($host, 'Meghna Garden Cottage', 'Narayanganj', 'flexible');
            $moderate = $this->property($host, 'Shitalakshya Riverside Villa', 'Narayanganj', 'moderate');
            $strict = $this->property($host, 'Karnaphuli Hill Retreat', 'Chattogram', 'strict');
            $soon = now()->lt(today()->setTime(14, 0)) ? 0 : 1;

            $this->stay(1, $flexible, $guest, 10);
            $this->stay(2, $flexible, $guest, $soon);
            $this->stay(3, $moderate, $guest, 14);
            $this->stay(4, $moderate, $guest, 3);
            $this->stay(5, $strict, $guest, 18);
            $this->stay(6, $strict, $guest, 5);
            $this->stay(7, $flexible, $guest, 30, 'pending');
            $cancelled = $this->stay(8, $flexible, $guest, 40);
            if ($cancelled->wasRecentlyCreated) {
                app(BookingCancellationService::class)->cancel($guest, $cancelled, 'Sample cancellation for viewing saved history.');
            }
            $this->stay(9, $moderate, $guest, -6, 'completed');
            $this->stay(10, $strict, $guest, 45, 'rejected');
            $this->stay(11, $flexible, $guest, 50, 'cancelled');
            // Separate examples remain available even after the main guest is used for testing.
            $this->stay(12, $flexible, $otherGuest, 22);
            $this->stay(13, $moderate, $otherGuest, 24);
            $this->stay(14, $strict, $otherGuest, 26);
            $this->stay(15, $flexible, $guest, -1);
            $expired = $this->stay(16, $flexible, $guest, 60, 'pending');
            if ($expired->wasRecentlyCreated) {
                $expired->update(['expires_at' => now()->subHour()]);
            }
        });
    }

    private function user(string $email, string $name, string $role): User
    {
        $user = User::query()->firstOrCreate(['email' => $email], [
            'name' => $name, 'role' => $role, 'password' => 'RoostDemo123!',
        ]);
        if ($user->role !== $role) {
            throw new RuntimeException('A cancellation demo account has a conflicting role.');
        }
        // Keep only these synthetic local demo accounts usable while testing F13.
        // This exemption is ignored outside local development by the User model.
        if (app()->environment('local') && ! $user->isFullyVerified()) {
            $user->forceFill(['verification_exempted_at' => now()])->save();
        }

        return $user;
    }

    private function property(User $host, string $title, string $location, string $policy): Property
    {
        $property = $host->properties()->firstOrCreate(['title' => $title], [
            'description' => 'A comfortable sample stay for trying cancellation policies.',
            'location' => $location, 'nightly_rate' => 5000, 'guest_capacity' => 4,
            'status' => 'published', 'instant_book' => true, 'cancellation_policy' => $policy,
            'cover_image_url' => asset('images/roost-courtyard.webp'),
        ]);
        if ($property->wasRecentlyCreated) {
            $room = $property->rooms()->create(['name' => 'Main bedroom', 'room_type' => 'bedroom', 'sort_order' => 0]);
            $room->beds()->create(['bed_type' => 'queen', 'quantity' => 1, 'sort_order' => 0]);
            $property->checkInGuide()->create([
                'check_in_time' => '14:00', 'check_out_time' => '11:00',
                'arrival_instructions' => 'Use the main entrance.',
            ]);
        }

        return $property;
    }

    private function stay(int $scenario, Property $property, User $guest, int $startsIn, string $status = 'confirmed'): Booking
    {
        $booking = $property->bookings()->firstOrCreate([
            'guest_id' => $guest->id,
            // A fresh dated batch avoids stale refund tiers without rewriting earlier test outcomes.
            'guest_message' => 'Cancellation demo '.today()->toDateString().' / '.self::SCENARIOS[$scenario],
        ], [
            'check_in' => today()->addDays($startsIn), 'check_out' => today()->addDays($startsIn + 3),
            'guest_count' => 2, 'subtotal' => 15000, 'discount_amount' => 1500, 'total_amount' => 13500,
            'status' => $status, 'confirmed_at' => in_array($status, ['confirmed', 'completed'], true) ? now() : null,
            'expires_at' => $status === 'pending' ? now()->addHours(24) : null,
            'decline_reason' => $status === 'rejected' ? 'Sample declined request.' : null,
            'cancellation_type' => $status === 'cancelled' ? Booking::CANCELLATION_EXPIRED : null,
        ]);
        if (! $booking->wasRecentlyCreated) {
            return $booking;
        }
        if ($status === 'cancelled') {
            $booking->update(['expires_at' => now()->subHour()]);
        }
        if (in_array($status, ['confirmed', 'pending', 'completed'], true)) {
            $promotion = $property->promotions()->firstOrCreate(['code' => 'F13'.strtoupper($property->cancellation_policy).'10'], [
                'host_id' => $property->host_id, 'name' => 'Sample stay discount',
                'promotion_type' => Promotion::TYPE_GENERAL, 'application_method' => Promotion::METHOD_CODE,
                'discount_type' => Promotion::DISCOUNT_PERCENTAGE, 'discount_value' => 10,
                'status' => Promotion::STATUS_ACTIVE, 'usage_limit' => 50, 'per_guest_limit' => 5,
            ]);
            $booking->promotionRedemption()->create([
                'promotion_id' => $promotion->id, 'guest_id' => $guest->id,
                'original_amount' => 15000, 'discount_amount' => 1500, 'final_amount' => 13500, 'redeemed_at' => now(),
            ]);
        }
        if ($status === 'confirmed') {
            app(AccessCodeService::class)->provisionForBooking($booking);
            app(TurnoverService::class)->scheduleForBooking($booking);
        }

        return $booking;
    }
}
