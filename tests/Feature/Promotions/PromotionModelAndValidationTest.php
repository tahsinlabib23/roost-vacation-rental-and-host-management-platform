<?php

namespace Tests\Feature\Promotions;

use App\Http\Requests\StoreBookingRequest;
use App\Http\Requests\Promotions\StorePromotionRequest;
use App\Http\Requests\Promotions\UpdatePromotionRequest;
use App\Models\Promotion;
use App\Models\PromotionRedemption;
use App\Models\Property;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class PromotionModelAndValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth'])->prefix('/_f15-validation')->group(function () {
            Route::post('/promotions', fn (StorePromotionRequest $request) => response()->json($request->validated()));
            Route::put(
                '/promotions/{promotion}',
                fn (UpdatePromotionRequest $request, Promotion $promotion) => response()->json($request->validated())
            );
            Route::post('/apply/{property}', fn (StoreBookingRequest $request, Property $property) => response()->json($request->validated()));
        });
    }

    public function test_promotion_models_expose_the_required_relationships_casts_and_active_scope(): void
    {
        $host = $this->createUser('Model Host', 'host');
        $guest = $this->createUser('Model Guest', 'guest');
        $property = $this->createProperty($host);
        $promotion = $this->createPromotion($host, $property);
        $redemption = PromotionRedemption::create([
            'promotion_id' => $promotion->id,
            'guest_id' => $guest->id,
            'original_amount' => 10000,
            'discount_amount' => 1000,
            'final_amount' => 9000,
            'redeemed_at' => now(),
        ]);

        $this->assertTrue($promotion->host->is($host));
        $this->assertTrue($promotion->property->is($property));
        $this->assertTrue($promotion->redemptions->contains($redemption));
        $this->assertTrue($host->hostPromotions->contains($promotion));
        $this->assertTrue($property->promotions->contains($promotion));
        $this->assertTrue($guest->promotionRedemptions->contains($redemption));
        $this->assertTrue($redemption->promotion->is($promotion));
        $this->assertTrue($redemption->guest->is($guest));
        $this->assertSame('10.00', $promotion->discount_value);
        $this->assertSame('1000.00', $redemption->discount_amount);
        $this->assertTrue(Promotion::active()->get()->contains($promotion));
    }

    public function test_store_request_normalizes_code_and_rejects_unowned_properties(): void
    {
        $host = $this->createUser('Validation Host', 'host');
        $otherHost = $this->createUser('Other Host', 'host');
        $ownedProperty = $this->createProperty($host, 'Owned Home');
        $otherProperty = $this->createProperty($otherHost, 'Other Home');

        $payload = $this->validPromotionPayload($ownedProperty, [
            'code' => ' welcome_10 ',
        ]);

        $this->actingAs($host)->postJson('/_f15-validation/promotions', $payload)
            ->assertOk()
            ->assertJsonPath('code', 'WELCOME_10');

        $this->actingAs($host)->postJson(
            '/_f15-validation/promotions',
            $this->validPromotionPayload($otherProperty)
        )->assertUnprocessable()->assertJsonValidationErrors('property_id');
    }

    public function test_request_enforces_promotion_specific_rules(): void
    {
        $host = $this->createUser('Rules Host', 'host');
        $property = $this->createProperty($host);

        $this->actingAs($host)->postJson('/_f15-validation/promotions', $this->validPromotionPayload($property, [
            'promotion_type' => Promotion::TYPE_WEEKLY,
            'minimum_nights' => 6,
            'discount_value' => 101,
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('discount_value')
            ->assertJsonMissingValidationErrors('minimum_nights');

        $this->actingAs($host)->postJson('/_f15-validation/promotions', $this->validPromotionPayload($property, [
            'promotion_type' => Promotion::TYPE_SEASONAL,
            'application_method' => Promotion::METHOD_CODE,
            'code' => 'SUMMER',
            'starts_at' => now()->addDay()->toDateTimeString(),
            'ends_at' => now()->addWeek()->toDateTimeString(),
        ]))->assertUnprocessable()->assertJsonValidationErrors('promotion_type');

        $this->actingAs($host)->postJson('/_f15-validation/promotions', $this->validPromotionPayload($property, [
            'promotion_type' => Promotion::TYPE_EARLY_BIRD,
            'minimum_advance_days' => null,
        ]))->assertUnprocessable()->assertJsonValidationErrors('minimum_advance_days');
    }

    public function test_weekly_and_monthly_requests_use_fixed_minimum_stays(): void
    {
        $host = $this->createUser('Fixed Stay Host', 'host');
        $property = $this->createProperty($host);

        $this->actingAs($host)->postJson('/_f15-validation/promotions', $this->validPromotionPayload($property, [
            'promotion_type' => Promotion::TYPE_WEEKLY,
            'minimum_nights' => 365,
        ]))->assertOk()
            ->assertJsonPath('minimum_nights', Promotion::WEEKLY_MINIMUM_NIGHTS);

        $this->actingAs($host)->postJson('/_f15-validation/promotions', $this->validPromotionPayload($property, [
            'promotion_type' => Promotion::TYPE_MONTHLY,
            'minimum_nights' => 1,
        ]))->assertOk()
            ->assertJsonPath('minimum_nights', Promotion::MONTHLY_MINIMUM_NIGHTS);
    }

    public function test_seasonal_request_sets_its_type_and_dates_from_the_selected_season(): void
    {
        CarbonImmutable::setTestNow('2026-12-01 12:00:00');

        try {
            $host = $this->createUser('Season Rules Host', 'host');
            $property = $this->createProperty($host);

            $this->actingAs($host)->postJson('/_f15-validation/promotions', $this->validPromotionPayload($property, [
                'application_method' => Promotion::METHOD_AUTOMATIC,
                'promotion_type' => Promotion::TYPE_GENERAL,
                'season' => 'winter',
                'code' => 'SHOULD-BE-REMOVED',
                'minimum_advance_days' => 30,
                'starts_at' => '2035-01-01 00:00:00',
                'ends_at' => '2035-12-31 23:59:59',
            ]))->assertOk()
                ->assertJsonPath('promotion_type', Promotion::TYPE_SEASONAL)
                ->assertJsonPath('season', 'winter')
                ->assertJsonPath('code', null)
                ->assertJsonPath('minimum_advance_days', null)
                ->assertJsonPath('starts_at', '2026-12-01 00:00:00')
                ->assertJsonPath('ends_at', '2027-02-28 23:59:59');
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_policy_limits_management_to_the_owning_host(): void
    {
        $owner = $this->createUser('Owner Host', 'host');
        $otherHost = $this->createUser('Second Host', 'host');
        $guest = $this->createUser('Policy Guest', 'guest');
        $promotion = $this->createPromotion($owner, $this->createProperty($owner));

        $this->assertTrue(Gate::forUser($owner)->allows('update', $promotion));
        $this->assertTrue(Gate::forUser($owner)->allows('activate', $promotion));
        $this->assertTrue(Gate::forUser($owner)->allows('pause', $promotion));
        $this->assertFalse(Gate::forUser($otherHost)->allows('update', $promotion));
        $this->assertFalse(Gate::forUser($guest)->allows('view', $promotion));
        $this->assertFalse(Gate::forUser($guest)->allows('create', Promotion::class));
    }

    public function test_update_and_apply_requests_enforce_their_actor_boundaries(): void
    {
        $owner = $this->createUser('Request Owner', 'host');
        $otherHost = $this->createUser('Request Outsider', 'host');
        $guest = $this->createUser('Request Guest', 'guest');
        $property = $this->createProperty($owner);
        $promotion = $this->createPromotion($owner, $property);

        $this->actingAs($owner)->putJson(
            "/_f15-validation/promotions/{$promotion->id}",
            $this->validPromotionPayload($property, ['code' => $promotion->code])
        )->assertOk();

        $this->actingAs($otherHost)->putJson(
            "/_f15-validation/promotions/{$promotion->id}",
            $this->validPromotionPayload($property, ['code' => $promotion->code])
        )->assertForbidden();

        $apply = [
            'property_id' => $property->id,
            'check_in' => now()->addWeek()->toDateString(),
            'check_out' => now()->addDays(10)->toDateString(),
            'coupon_code' => ' save10 ', 'guest_count' => 2,
        ];

        $this->actingAs($guest)->postJson("/_f15-validation/apply/{$property->id}", $apply)
            ->assertOk()->assertJsonPath('coupon_code', 'SAVE10');
        $this->actingAs($owner)->postJson("/_f15-validation/apply/{$property->id}", $apply)->assertForbidden();
    }

    private function createUser(string $name, string $role): User
    {
        return $this->verifiedUser([
            'name' => $name,
            'email' => Str::slug($name).'-'.Str::uuid().'@example.test',
            'password' => 'Promotion-password-123',
            'role' => $role,
        ]);
    }

    private function createProperty(User $host, string $title = 'Promotion Home'): Property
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

    private function createPromotion(User $host, Property $property): Promotion
    {
        return Promotion::create([
            'host_id' => $host->id,
            'property_id' => $property->id,
            'name' => 'Model Promotion',
            'code' => 'MODEL10',
            'promotion_type' => Promotion::TYPE_GENERAL,
            'application_method' => Promotion::METHOD_CODE,
            'discount_type' => Promotion::DISCOUNT_PERCENTAGE,
            'discount_value' => 10,
            'minimum_nights' => 1,
            'minimum_subtotal' => 0,
            'status' => Promotion::STATUS_ACTIVE,
        ]);
    }

    private function validPromotionPayload(Property $property, array $overrides = []): array
    {
        return array_merge([
            'property_id' => $property->id,
            'name' => 'Welcome discount',
            'promotion_type' => Promotion::TYPE_GENERAL,
            'application_method' => Promotion::METHOD_CODE,
            'code' => 'WELCOME10',
            'discount_type' => Promotion::DISCOUNT_PERCENTAGE,
            'discount_value' => 10,
            'minimum_nights' => 1,
            'minimum_subtotal' => 0,
            'minimum_advance_days' => null,
            'starts_at' => null,
            'ends_at' => null,
            'usage_limit' => 100,
            'per_guest_limit' => 1,
            'status' => Promotion::STATUS_DRAFT,
        ], $overrides);
    }
}
