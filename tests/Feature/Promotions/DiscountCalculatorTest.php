<?php

namespace Tests\Feature\Promotions;

use App\Models\Promotion;
use App\Models\PromotionRedemption;
use App\Models\Property;
use App\Models\User;
use App\Services\DiscountCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

class DiscountCalculatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow('2026-11-14 12:00:00');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_it_selects_the_largest_eligible_discount_without_stacking_or_redeeming(): void
    {
        [$host, $guest, $property] = $this->fixture();
        $coupon = $this->promotion($host, $property, [
            'name' => 'Ten percent coupon',
            'code' => 'SAVE10',
            'discount_value' => 10,
        ]);
        $seasonal = $this->promotion($host, $property, [
            'name' => 'Autumn seasonal offer',
            'code' => null,
            'promotion_type' => Promotion::TYPE_SEASONAL,
            'application_method' => Promotion::METHOD_AUTOMATIC,
            'discount_value' => 25,
            'starts_at' => '2026-11-01 00:00:00',
            'ends_at' => '2026-12-31 23:59:59',
        ]);

        $result = app(DiscountCalculator::class)->calculate(
            $guest,
            $property,
            '2026-11-20',
            '2026-11-24',
            1000,
            ' save10 ',
        );

        $this->assertTrue($result['eligible']);
        $this->assertTrue($result['promotion']->is($seasonal));
        $this->assertFalse($result['promotion']->is($coupon));
        $this->assertSame(4, $result['nights']);
        $this->assertSame(1000.0, $result['original_amount']);
        $this->assertSame(250.0, $result['discount_amount']);
        $this->assertSame(750.0, $result['final_amount']);
        $this->assertDatabaseCount('promotion_redemptions', 0);
    }

    public function test_automatic_seasonal_discount_applies_only_when_the_stay_is_inside_its_period(): void
    {
        [$host, $guest, $property] = $this->fixture();
        $seasonal = $this->promotion($host, $property, [
            'name' => 'November seasonal saving',
            'code' => null,
            'promotion_type' => Promotion::TYPE_SEASONAL,
            'application_method' => Promotion::METHOD_AUTOMATIC,
            'discount_value' => 20,
            'starts_at' => '2026-11-01 00:00:00',
            'ends_at' => '2026-11-30 23:59:59',
        ]);
        $calculator = app(DiscountCalculator::class);

        $insideSeason = $calculator->calculate(
            $guest,
            $property,
            '2026-11-20',
            '2026-11-23',
            15000,
        );

        $this->assertTrue($insideSeason['eligible']);
        $this->assertTrue($insideSeason['promotion']->is($seasonal));
        $this->assertSame(3000.0, $insideSeason['discount_amount']);
        $this->assertSame(12000.0, $insideSeason['final_amount']);

        $beforeSeason = $calculator->calculate(
            $guest,
            $property,
            '2026-10-28',
            '2026-10-31',
            15000,
        );

        $this->assertFalse($beforeSeason['eligible']);
        $this->assertNull($beforeSeason['promotion']);
        $this->assertSame(0.0, $beforeSeason['discount_amount']);
        $this->assertSame(15000.0, $beforeSeason['final_amount']);
        $this->assertStringContainsString('begins before', $beforeSeason['explanation']);

        $afterSeason = $calculator->calculate(
            $guest,
            $property,
            '2026-12-01',
            '2026-12-04',
            15000,
        );

        $this->assertFalse($afterSeason['eligible']);
        $this->assertNull($afterSeason['promotion']);
        $this->assertSame(0.0, $afterSeason['discount_amount']);
        $this->assertSame(15000.0, $afterSeason['final_amount']);
        $this->assertStringContainsString('ends after', $afterSeason['explanation']);
        $this->assertDatabaseCount('promotion_redemptions', 0);
    }

    public function test_fixed_discounts_are_capped_so_the_total_never_becomes_negative(): void
    {
        [$host, $guest, $property] = $this->fixture();
        $promotion = $this->promotion($host, $property, [
            'code' => 'FIXED500',
            'discount_type' => Promotion::DISCOUNT_FIXED,
            'discount_value' => 500,
        ]);

        $result = app(DiscountCalculator::class)->calculate(
            $guest,
            $property,
            '2026-11-20',
            '2026-11-22',
            300,
            'fixed500',
        );

        $this->assertTrue($result['promotion']->is($promotion));
        $this->assertSame(300.0, $result['discount_amount']);
        $this->assertSame(0.0, $result['final_amount']);
    }

    public function test_it_rejects_inactive_scheduled_expired_and_wrong_property_coupons(): void
    {
        [$host, $guest, $property] = $this->fixture();
        $otherProperty = $this->property($host, 'Other Home');
        $promotion = $this->promotion($host, $property, ['code' => 'STATE10']);
        $calculator = app(DiscountCalculator::class);

        $promotion->update(['status' => Promotion::STATUS_PAUSED]);
        $this->assertStringContainsString('not active', $calculator->calculate(
            $guest, $property, '2026-11-20', '2026-11-22', 1000, 'STATE10'
        )['explanation']);

        $promotion->update([
            'status' => Promotion::STATUS_ACTIVE,
            'starts_at' => '2026-11-15 00:00:00',
            'ends_at' => '2026-12-31 23:59:59',
        ]);
        $this->assertStringContainsString('scheduled', $calculator->calculate(
            $guest, $property, '2026-11-20', '2026-11-22', 1000, 'STATE10'
        )['explanation']);

        $promotion->update([
            'starts_at' => '2026-10-01 00:00:00',
            'ends_at' => '2026-11-13 23:59:59',
        ]);
        $this->assertStringContainsString('expired', $calculator->calculate(
            $guest, $property, '2026-11-20', '2026-11-22', 1000, 'STATE10'
        )['explanation']);

        $promotion->update(['starts_at' => null, 'ends_at' => null]);
        $this->assertStringContainsString('selected property', $calculator->calculate(
            $guest, $otherProperty, '2026-11-20', '2026-11-22', 1000, 'STATE10'
        )['explanation']);
    }

    public function test_it_enforces_night_subtotal_early_bird_and_stay_date_rules(): void
    {
        [$host, $guest, $property] = $this->fixture();
        $promotion = $this->promotion($host, $property, [
            'code' => 'RULES10',
            'promotion_type' => Promotion::TYPE_WEEKLY,
            'minimum_nights' => 7,
            'minimum_subtotal' => 1000,
        ]);
        $calculator = app(DiscountCalculator::class);

        $this->assertStringContainsString('7 nights', $calculator->calculate(
            $guest, $property, '2026-11-20', '2026-11-23', 2000, 'RULES10'
        )['explanation']);

        $this->assertStringContainsString('minimum subtotal', $calculator->calculate(
            $guest, $property, '2026-11-20', '2026-11-27', 500, 'RULES10'
        )['explanation']);

        $promotion->update([
            'promotion_type' => Promotion::TYPE_EARLY_BIRD,
            'minimum_nights' => 1,
            'minimum_subtotal' => 0,
            'minimum_advance_days' => 30,
        ]);
        $this->assertStringContainsString('30 days', $calculator->calculate(
            $guest, $property, '2026-11-20', '2026-11-22', 1000, 'RULES10'
        )['explanation']);

        $promotion->update([
            'promotion_type' => Promotion::TYPE_GENERAL,
            'minimum_advance_days' => null,
            'starts_at' => '2026-11-01 00:00:00',
            'ends_at' => '2026-11-25 23:59:59',
        ]);
        $this->assertStringContainsString('ends after', $calculator->calculate(
            $guest, $property, '2026-11-24', '2026-11-27', 1000, 'RULES10'
        )['explanation']);
    }

    public function test_it_enforces_total_and_per_guest_redemption_limits(): void
    {
        [$host, $guest, $property] = $this->fixture();
        $otherGuest = $this->user('Other Guest', 'guest');
        $promotion = $this->promotion($host, $property, [
            'code' => 'LIMIT10',
            'usage_limit' => 2,
            'per_guest_limit' => 1,
        ]);
        $this->redemption($promotion, $guest);
        $calculator = app(DiscountCalculator::class);

        $this->assertStringContainsString('usage limit', $calculator->calculate(
            $guest, $property, '2026-11-20', '2026-11-22', 1000, 'LIMIT10'
        )['explanation']);

        $this->redemption($promotion, $otherGuest);
        $this->assertStringContainsString('total usage limit', $calculator->calculate(
            $otherGuest, $property, '2026-11-20', '2026-11-22', 1000, 'LIMIT10'
        )['explanation']);
    }

    public function test_invalid_inputs_are_rejected_before_calculation(): void
    {
        [, $guest, $property] = $this->fixture();
        $calculator = app(DiscountCalculator::class);

        $this->expectException(InvalidArgumentException::class);
        $calculator->calculate($guest, $property, '2026-11-22', '2026-11-20', 1000);
    }

    public function test_coupon_codes_are_normalized_and_monthly_rules_require_twenty_eight_nights(): void
    {
        [$host, $guest, $property] = $this->fixture();
        $promotion = $this->promotion($host, $property, [
            'name' => 'Monthly saving',
            'code' => 'MONTHLY10',
            'promotion_type' => Promotion::TYPE_MONTHLY,
            'minimum_nights' => 28,
        ]);
        $calculator = app(DiscountCalculator::class);

        $rejected = $calculator->calculate(
            $guest,
            $property,
            '2026-12-01',
            '2026-12-28',
            27000,
            ' monthly10 ',
        );
        $this->assertFalse($rejected['eligible']);
        $this->assertStringContainsString('28 nights', $rejected['explanation']);

        $accepted = $calculator->calculate(
            $guest,
            $property,
            '2026-12-01',
            '2026-12-29',
            28000,
            ' monthly10 ',
        );
        $this->assertTrue($accepted['eligible']);
        $this->assertTrue($accepted['promotion']->is($promotion));
        $this->assertSame(2800.0, $accepted['discount_amount']);
        $this->assertSame(25200.0, $accepted['final_amount']);
    }

    private function fixture(): array
    {
        $host = $this->user('Promotion Host', 'host');
        $guest = $this->user('Promotion Guest', 'guest');

        return [$host, $guest, $this->property($host)];
    }

    private function user(string $name, string $role): User
    {
        return User::create([
            'name' => $name,
            'email' => Str::slug($name).'-'.Str::uuid().'@example.test',
            'password' => 'Promotion-password-123',
            'role' => $role,
        ]);
    }

    private function property(User $host, string $title = 'Discount Home'): Property
    {
        return Property::create([
            'host_id' => $host->id,
            'title' => $title,
            'location' => 'Dhaka',
            'nightly_rate' => 5000,
            'status' => 'published',
            'guest_capacity' => 4,
        ]);
    }

    private function promotion(User $host, Property $property, array $overrides = []): Promotion
    {
        return Promotion::create(array_merge([
            'host_id' => $host->id,
            'property_id' => $property->id,
            'name' => 'Test promotion',
            'code' => 'TEST10',
            'promotion_type' => Promotion::TYPE_GENERAL,
            'application_method' => Promotion::METHOD_CODE,
            'discount_type' => Promotion::DISCOUNT_PERCENTAGE,
            'discount_value' => 10,
            'minimum_nights' => 1,
            'minimum_subtotal' => 0,
            'status' => Promotion::STATUS_ACTIVE,
        ], $overrides));
    }

    private function redemption(Promotion $promotion, User $guest): PromotionRedemption
    {
        return PromotionRedemption::create([
            'promotion_id' => $promotion->id,
            'guest_id' => $guest->id,
            'original_amount' => 1000,
            'discount_amount' => 100,
            'final_amount' => 900,
            'redeemed_at' => now(),
        ]);
    }
}
