<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Property;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ListingReviewDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Listing review demo data is only available locally or in tests.');
        }

        DB::transaction(function (): void {
            $examples = [
                ['Nabila Chowdhury', 5, 4, 'The host was welcoming and communicated clearly.', 'Clean rooms and a peaceful location. A comfortable stay.'],
                ['Risto Roy', 4, 5, 'Helpful hosting and a straightforward arrival.', 'The place was well maintained and matched its description.'],
                ['Tanvir Hasan', 5, 4, 'A thoughtful host who answered our questions promptly.', 'A pleasant stay with comfortable rooms and a convenient location.'],
            ];
            foreach ($examples as $index => [$name, $hostRating, $placeRating, $hostComment, $placeComment]) {
                $guest = User::firstOrCreate(['email' => 'f10.listing.guest'.($index + 1).'@example.test'], [
                    'name' => $name, 'role' => 'guest', 'password' => 'RoostDemo123!',
                ]);
                if ($guest->role !== 'guest') {
                    throw new RuntimeException('A listing-review demo email belongs to another role.');
                }
                if (app()->environment('local') && ! $guest->isFullyVerified()) {
                    $guest->forceFill(['verification_exempted_at' => now()])->save();
                }
                foreach (Property::where('status', 'published')->get() as $property) {
                    $booking = Booking::firstOrCreate([
                        'property_id' => $property->id, 'guest_id' => $guest->id,
                        'guest_message' => 'F10 listing review demo / sample '.($index + 1),
                    ], [
                        'check_in' => today()->subDays(13 + $index * 4),
                        'check_out' => today()->subDays(10 + $index * 4),
                        'guest_count' => 1, 'status' => Booking::STATUS_COMPLETED,
                        'subtotal' => (float) $property->nightly_rate * 3,
                        'discount_amount' => 0, 'total_amount' => (float) $property->nightly_rate * 3,
                    ]);
                    $booking->reviews()->firstOrCreate(['reviewer_id' => $guest->id], [
                        'property_id' => $property->id, 'reviewee_id' => $property->host_id,
                        'reviewer_role' => Review::ROLE_GUEST,
                        'host_rating' => $hostRating, 'host_review' => $hostComment,
                        'property_rating' => $placeRating, 'property_review' => $placeComment,
                    ]);
                }
            }
        });
    }
}
