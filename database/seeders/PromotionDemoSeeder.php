<?php

namespace Database\Seeders;

use App\Models\Promotion;
use App\Models\PromotionRedemption;
use App\Models\Property;
use App\Models\User;
use App\Services\SeasonPeriodResolver;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class PromotionDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Promotion demo data may only be seeded in local or testing environments.');
        }

        $hostMaya = $this->demoUser('f6.host1@example.test', 'Maya Rahman', 'host');
        $hostNadia = $this->demoUser('f6.host2@example.test', 'Nadia Karim', 'host');
        $hostArif = $this->demoUser('f15.host3@example.test', 'Arif Hossain', 'host');
        $hostSamira = $this->demoUser('f15.host4@example.test', 'Samira Ahmed', 'host');
        $hostImran = $this->demoUser('f15.host5@example.test', 'Imran Chowdhury', 'host');
        $hostNusrat = $this->demoUser('f15.host6@example.test', 'Nusrat Jahan', 'host');
        $hostFarhan = $this->demoUser('f15.host7@example.test', 'Farhan Kabir', 'host');
        $guestOne = $this->demoUser('f6.guest1@example.test', 'F6 Guest One', 'guest');
        $guestTwo = $this->demoUser('f6.guest2@example.test', 'F6 Guest Two', 'guest');
        $guestThree = $this->demoUser('f15.guest3@example.test', 'Risto Roy', 'guest');

        $gardenCottage = $this->demoProperty(
            $hostMaya,
            'Maya Garden Cottage',
            'Dhanmondi, Dhaka',
            6500,
        );
        $gardenLoft = $this->demoProperty(
            $hostMaya,
            'Maya Garden Loft',
            'Banani, Dhaka',
            7200,
        );
        $riverHouse = $this->demoProperty(
            $hostNadia,
            'Nadia River House',
            'Uttara, Dhaka',
            8000,
        );
        $this->demoProperty($hostArif, 'Arif Coastal Villa', 'Cox\'s Bazar', 9500);
        $this->demoProperty($hostSamira, 'Samira Tea Garden Retreat', 'Sreemangal, Sylhet', 7800);
        $this->demoProperty($hostImran, 'Imran Lakeview Apartment', 'Gulshan, Dhaka', 11000);
        $this->demoProperty($hostNusrat, 'Nusrat Hill Cottage', 'Bandarban', 6800);
        $this->demoProperty($hostFarhan, 'Farhan Heritage Home', 'Old Dhaka', 5900);

        $earlyBird = $this->codePromotion('EARLYBIRD15', [
            'host_id' => $hostMaya->id,
            'property_id' => $gardenCottage->id,
            'name' => 'Early booking offer',
            'promotion_type' => Promotion::TYPE_EARLY_BIRD,
            'discount_type' => Promotion::DISCOUNT_PERCENTAGE,
            'discount_value' => 15,
            'minimum_nights' => 3,
            'minimum_subtotal' => 10000,
            'minimum_advance_days' => 14,
            'starts_at' => now()->startOfDay(),
            'ends_at' => now()->addMonths(6)->endOfDay(),
            'usage_limit' => 50,
            'per_guest_limit' => 1,
            'status' => Promotion::STATUS_ACTIVE,
        ]);

        $winter = app(SeasonPeriodResolver::class)->resolve('winter');

        $this->automaticPromotion($hostNadia, $riverHouse, 'Winter seasonal saving', [
            'promotion_type' => Promotion::TYPE_SEASONAL,
            'season' => 'winter',
            'discount_type' => Promotion::DISCOUNT_PERCENTAGE,
            'discount_value' => 25,
            'minimum_nights' => 2,
            'minimum_subtotal' => 0,
            'minimum_advance_days' => null,
            'starts_at' => $winter['starts_at'],
            'ends_at' => $winter['ends_at'],
            'usage_limit' => 100,
            'per_guest_limit' => 2,
            'status' => Promotion::STATUS_ACTIVE,
        ]);

        $this->codePromotion('WEEKLY10', [
            'host_id' => $hostMaya->id,
            'property_id' => $gardenLoft->id,
            'name' => 'Weekly stay saving',
            'promotion_type' => Promotion::TYPE_WEEKLY,
            'discount_type' => Promotion::DISCOUNT_PERCENTAGE,
            'discount_value' => 10,
            'minimum_nights' => Promotion::WEEKLY_MINIMUM_NIGHTS,
            'minimum_subtotal' => 25000,
            'minimum_advance_days' => null,
            'starts_at' => now()->startOfDay(),
            'ends_at' => now()->addMonths(6)->endOfDay(),
            'usage_limit' => 75,
            'per_guest_limit' => 1,
            'status' => Promotion::STATUS_ACTIVE,
        ]);

        $this->codePromotion('EXPIRED10', [
            'host_id' => $hostMaya->id,
            'property_id' => $gardenCottage->id,
            'name' => 'Expired demonstration coupon',
            'promotion_type' => Promotion::TYPE_GENERAL,
            'discount_type' => Promotion::DISCOUNT_PERCENTAGE,
            'discount_value' => 10,
            'minimum_nights' => 1,
            'minimum_subtotal' => 0,
            'minimum_advance_days' => null,
            'starts_at' => now()->subMonths(2)->startOfDay(),
            'ends_at' => now()->subMonth()->endOfDay(),
            'usage_limit' => 20,
            'per_guest_limit' => 1,
            'status' => Promotion::STATUS_ACTIVE,
        ]);

        $this->codePromotion('PAUSED20', [
            'host_id' => $hostNadia->id,
            'property_id' => $riverHouse->id,
            'name' => 'Paused demonstration coupon',
            'promotion_type' => Promotion::TYPE_GENERAL,
            'discount_type' => Promotion::DISCOUNT_PERCENTAGE,
            'discount_value' => 20,
            'minimum_nights' => 2,
            'minimum_subtotal' => 10000,
            'minimum_advance_days' => null,
            'starts_at' => now()->startOfDay(),
            'ends_at' => now()->addMonths(2)->endOfDay(),
            'usage_limit' => 30,
            'per_guest_limit' => 1,
            'status' => Promotion::STATUS_PAUSED,
        ]);

        $this->demoRedemption($earlyBird, $guestOne, 30000, 4500, now()->subDays(2));
        $this->demoRedemption($earlyBird, $guestTwo, 24000, 3600, now()->subDays(5));
        $this->demoRedemption($earlyBird, $guestThree, 20000, 3000, now()->subDays(9));
    }

    private function demoUser(string $email, string $name, string $role): User
    {
        return User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'role' => $role,
                'password' => Hash::make('RoostDemo123!'),
            ],
        );
    }

    private function demoProperty(
        User $host,
        string $title,
        string $location,
        float $nightlyRate,
    ): Property {
        return Property::query()->updateOrCreate(
            ['host_id' => $host->id, 'title' => $title],
            [
                'location' => $location,
                'nightly_rate' => $nightlyRate,
                'status' => 'published',
                'guest_capacity' => 4,
            ],
        );
    }

    private function codePromotion(string $code, array $attributes): Promotion
    {
        return Promotion::query()->updateOrCreate(
            ['code' => $code],
            array_merge($attributes, [
                'code' => $code,
                'application_method' => Promotion::METHOD_CODE,
            ]),
        );
    }

    private function automaticPromotion(
        User $host,
        Property $property,
        string $name,
        array $attributes,
    ): Promotion {
        return Promotion::query()->updateOrCreate(
            [
                'host_id' => $host->id,
                'property_id' => $property->id,
                'name' => $name,
            ],
            array_merge($attributes, [
                'code' => null,
                'application_method' => Promotion::METHOD_AUTOMATIC,
            ]),
        );
    }

    private function demoRedemption(
        Promotion $promotion,
        User $guest,
        float $originalAmount,
        float $discountAmount,
        mixed $redeemedAt,
    ): PromotionRedemption {
        return PromotionRedemption::query()->updateOrCreate(
            [
                'promotion_id' => $promotion->id,
                'guest_id' => $guest->id,
                'booking_id' => null,
            ],
            [
                'original_amount' => $originalAmount,
                'discount_amount' => $discountAmount,
                'final_amount' => $originalAmount - $discountAmount,
                'redeemed_at' => $redeemedAt,
            ],
        );
    }
}
