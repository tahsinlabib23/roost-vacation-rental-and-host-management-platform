<?php

namespace Database\Seeders;

use App\Models\Amenity;
use App\Models\Booking;
use App\Models\Dispute;
use App\Models\DisputeMessage;
use App\Models\Property;
use App\Models\PropertyCalendarDay;
use App\Models\SecurityDeposit;
use App\Models\User;
use Illuminate\Database\Seeder;

class MissingFeaturesDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! Property::query()->where('title', 'Gulshan Lakeview Apartment')->exists()) {
            $this->call(FiveFeaturesDemoSeeder::class);
        }

        if (app()->environment('local')) {
            $demoEmails = [
                'mahin@gmail.com',
                'guest@roost.test',
                'cohost@roost.test',
                'tawsiyatcm@gmail.com',
            ];

            User::query()
                ->whereIn('email', $demoEmails)
                ->get()
                ->each(function (User $account): void {
                    if (! $account->isFullyVerified()) {
                        $account->forceFill(['verification_exempted_at' => now()])->save();
                    }
                });
        }

        $gulshan = Property::query()->where('title', 'Gulshan Lakeview Apartment')->first();
        $banani = Property::query()->where('title', 'Banani Terracotta Loft')->first();
        $coxs = Property::query()->where('title', 'Inani Beachfront Villa')->first();

        $wifi = Amenity::query()->where('slug', 'wifi')->first();
        $ac = Amenity::query()->where('slug', 'ac')->first();
        $kitchen = Amenity::query()->where('slug', 'kitchen')->first();
        $smokeAlarm = Amenity::query()->where('slug', 'smoke_alarm')->first();
        $firstAid = Amenity::query()->where('slug', 'first_aid')->first();
        $stepFree = Amenity::query()->where('slug', 'step_free')->first();

        if ($gulshan) {
            $gulshan->update([
                'latitude' => 23.7925000,
                'longitude' => 90.4078000,
                'minimum_nights' => 2,
                'description' => 'Quiet lakeside apartment in Gulshan with private balcony and workspace.',
            ]);
            $gulshan->amenities()->syncWithoutDetaching(
                collect([$wifi, $ac, $kitchen, $smokeAlarm, $stepFree])->filter()->pluck('id')->all()
            );
        }

        if ($banani) {
            $banani->update([
                'latitude' => 23.7937000,
                'longitude' => 90.4066000,
                'minimum_nights' => 1,
                'description' => 'Warm terracotta loft steps from Banani cafes and dining.',
            ]);
            $banani->amenities()->syncWithoutDetaching(
                collect([$wifi, $ac, $smokeAlarm])->filter()->pluck('id')->all()
            );
        }

        if ($coxs) {
            $coxs->update([
                'latitude' => 21.1869000,
                'longitude' => 92.0544000,
                'minimum_nights' => 3,
                'description' => 'Spacious family villa overlooking Inani Beach near Cox\'s Bazar.',
            ]);
            $coxs->amenities()->syncWithoutDetaching(
                collect([$wifi, $ac, $kitchen, $smokeAlarm, $firstAid])->filter()->pluck('id')->all()
            );

            // Peak weekend override with custom nightly rate and 4-night minimum stay
            foreach ([14, 15, 16] as $offset) {
                PropertyCalendarDay::updateOrCreate(
                    [
                        'property_id' => $coxs->id,
                        'calendar_date' => now()->addDays($offset)->toDateString(),
                    ],
                    [
                        'is_available' => true,
                        'nightly_rate' => 11500.00,
                        'minimum_nights' => 4,
                        'block_reason' => null,
                    ]
                );
            }
        }

        $guest = User::query()->where('email', 'guest@roost.test')->first();
        $host = User::query()->where('email', 'mahin@gmail.com')->first();
        $admin = User::query()->where('email', 'admin@roost.test')->first();

        if (! $guest || ! $host || ! $gulshan || ! $banani) {
            return;
        }

        $gulshanBooking = Booking::query()
            ->where('property_id', $gulshan->id)
            ->where('guest_id', $guest->id)
            ->first();

        $bananiBooking = Booking::query()
            ->where('property_id', $banani->id)
            ->where('guest_id', $guest->id)
            ->first();

        if ($gulshanBooking) {
            $disputeOne = Dispute::firstOrCreate(
                ['reference_code' => 'DSP-2026-1001'],
                [
                    'booking_id' => $gulshanBooking->id,
                    'property_id' => $gulshan->id,
                    'opened_by_id' => $guest->id,
                    'against_user_id' => $host->id,
                    'assigned_admin_id' => $admin?->id,
                    'category' => Dispute::CATEGORY_CLEANLINESS_SAFETY,
                    'priority' => Dispute::PRIORITY_HIGH,
                    'status' => Dispute::STATUS_UNDER_MEDIATION,
                    'subject' => 'Air conditioning unit not cooling on arrival',
                    'description' => 'The living room AC blew warm air during the first night despite the listing advertising air conditioning in all rooms.',
                    'requested_amount' => 3000.00,
                    'approved_amount' => 0.00,
                    'escalated_at' => now()->subHours(6),
                ]
            );

            if ($disputeOne->messages()->count() === 0) {
                DisputeMessage::create([
                    'dispute_id' => $disputeOne->id,
                    'sender_id' => $guest->id,
                    'entry_type' => DisputeMessage::TYPE_MESSAGE,
                    'body' => 'The living room AC blew warm air during the first night. Requesting a partial refund.',
                    'is_internal' => false,
                ]);
                DisputeMessage::create([
                    'dispute_id' => $disputeOne->id,
                    'sender_id' => $host->id,
                    'entry_type' => DisputeMessage::TYPE_MESSAGE,
                    'body' => 'Technician replaced the capacitor the next afternoon; happy to discuss a fair one-night adjustment.',
                    'is_internal' => false,
                ]);
                if ($admin) {
                    DisputeMessage::create([
                        'dispute_id' => $disputeOne->id,
                        'sender_id' => $admin->id,
                        'entry_type' => DisputeMessage::TYPE_MEDIATION_NOTE,
                        'body' => 'Verify technician invoice timestamp before approving final split.',
                        'is_internal' => true,
                    ]);
                }
            }
        }

        if ($bananiBooking) {
            $deposit = SecurityDeposit::query()->where('booking_id', $bananiBooking->id)->first();

            $disputeTwo = Dispute::firstOrCreate(
                ['reference_code' => 'DSP-2026-1002'],
                [
                    'booking_id' => $bananiBooking->id,
                    'property_id' => $banani->id,
                    'security_deposit_id' => $deposit?->id,
                    'opened_by_id' => $host->id,
                    'against_user_id' => $guest->id,
                    'category' => Dispute::CATEGORY_DAMAGE_CLAIM,
                    'priority' => Dispute::PRIORITY_NORMAL,
                    'status' => Dispute::STATUS_OPEN,
                    'subject' => 'Dining table scratch repair claim',
                    'description' => 'Submitting formal mediation case for the surface scratch observed after checkout on the oak dining table.',
                    'requested_amount' => 1500.00,
                    'approved_amount' => 0.00,
                ]
            );

            if ($disputeTwo->messages()->count() === 0) {
                DisputeMessage::create([
                    'dispute_id' => $disputeTwo->id,
                    'sender_id' => $host->id,
                    'entry_type' => DisputeMessage::TYPE_MESSAGE,
                    'body' => 'Linked to the deposit claim. Carpentry estimate is ৳1,500.',
                    'is_internal' => false,
                ]);
            }
        }
    }
}
