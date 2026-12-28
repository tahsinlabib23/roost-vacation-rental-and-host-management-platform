<?php

namespace Tests\Feature\Promotions;

use App\Models\Promotion;
use App\Models\PromotionRedemption;
use App\Models\Property;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class HostPromotionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_promotion_management_routes_require_authentication_and_host_role(): void
    {
        $guest = $this->user('Route Guest', 'guest');

        $this->get(route('promotions.index'))->assertRedirect(route('login'));
        $this->actingAs($guest)->get(route('promotions.index'))->assertForbidden();
        $this->actingAs($guest)->get(route('promotions.create'))->assertForbidden();
    }

    public function test_host_can_store_a_promotion_only_for_an_owned_property(): void
    {
        $host = $this->user('Store Host', 'host');
        $otherHost = $this->user('Other Store Host', 'host');
        $ownedProperty = $this->property($host, 'Owned Home');
        $otherProperty = $this->property($otherHost, 'Other Home');

        $this->actingAs($host)->post(route('promotions.store'), $this->payload($ownedProperty, [
            'code' => ' host10 ',
        ]))->assertRedirect();

        $promotion = Promotion::query()->sole();
        $this->assertSame($host->id, $promotion->host_id);
        $this->assertSame($ownedProperty->id, $promotion->property_id);
        $this->assertSame('HOST10', $promotion->code);

        $this->actingAs($host)->post(
            route('promotions.store'),
            $this->payload($otherProperty, ['code' => 'OTHER10'])
        )->assertSessionHasErrors('property_id');

        $this->assertDatabaseCount('promotions', 1);
    }

    public function test_weekly_and_monthly_promotions_ignore_changed_minimum_stays(): void
    {
        $host = $this->user('Fixed Minimum Host', 'host');
        $property = $this->property($host, 'Fixed Minimum Home');

        $this->actingAs($host)->post(route('promotions.store'), $this->payload($property, [
            'code' => 'WEEKLYFIXED',
            'promotion_type' => Promotion::TYPE_WEEKLY,
            'minimum_nights' => 200,
        ]))->assertRedirect();

        $this->actingAs($host)->post(route('promotions.store'), $this->payload($property, [
            'code' => 'MONTHLYFIXED',
            'promotion_type' => Promotion::TYPE_MONTHLY,
            'minimum_nights' => 1,
        ]))->assertRedirect();

        $this->assertSame(
            Promotion::WEEKLY_MINIMUM_NIGHTS,
            Promotion::query()->where('code', 'WEEKLYFIXED')->value('minimum_nights'),
        );
        $this->assertSame(
            Promotion::MONTHLY_MINIMUM_NIGHTS,
            Promotion::query()->where('code', 'MONTHLYFIXED')->value('minimum_nights'),
        );
    }

    public function test_owner_can_update_activate_and_pause_but_another_host_cannot(): void
    {
        $owner = $this->user('Owner Host', 'host');
        $otherHost = $this->user('Unauthorized Host', 'host');
        $property = $this->property($owner);
        $promotion = $this->promotion($owner, $property);

        $this->actingAs($owner)->put(
            route('promotions.update', $promotion),
            $this->payload($property, ['name' => 'Updated promotion', 'code' => $promotion->code])
        )->assertRedirect(route('promotions.show', $promotion));
        $this->assertSame('Updated promotion', $promotion->fresh()->name);

        $this->actingAs($owner)->patch(route('promotions.activate', $promotion))
            ->assertRedirect(route('promotions.show', $promotion));
        $this->assertSame(Promotion::STATUS_ACTIVE, $promotion->fresh()->status);

        $this->actingAs($owner)->patch(route('promotions.pause', $promotion))
            ->assertRedirect(route('promotions.show', $promotion));
        $this->assertSame(Promotion::STATUS_PAUSED, $promotion->fresh()->status);

        $this->actingAs($otherHost)->patch(route('promotions.activate', $promotion))->assertForbidden();
        $this->assertSame(Promotion::STATUS_PAUSED, $promotion->fresh()->status);
    }

    public function test_named_routes_generate_the_expected_resource_urls(): void
    {
        $this->assertStringEndsWith('/promotions', route('promotions.index'));
        $this->assertStringEndsWith('/promotions/create', route('promotions.create'));
        $this->assertStringEndsWith('/promotions/7', route('promotions.show', 7));
        $this->assertStringEndsWith('/promotions/7/edit', route('promotions.edit', 7));
        $this->assertStringEndsWith('/promotions/7/activate', route('promotions.activate', 7));
        $this->assertStringEndsWith('/promotions/7/pause', route('promotions.pause', 7));
        $this->assertStringEndsWith('/promotions/7', route('promotions.destroy', 7));
    }

    public function test_owner_can_delete_an_unused_promotion_but_another_host_cannot(): void
    {
        $owner = $this->user('Delete Owner', 'host');
        $otherHost = $this->user('Delete Intruder', 'host');
        $property = $this->property($owner, 'Delete House');
        $promotion = $this->promotion($owner, $property, ['code' => 'DELETE10']);

        $this->actingAs($otherHost)
            ->delete(route('promotions.destroy', $promotion))
            ->assertForbidden();

        $this->assertDatabaseHas('promotions', ['id' => $promotion->id]);

        $this->actingAs($owner)
            ->delete(route('promotions.destroy', $promotion))
            ->assertRedirect(route('promotions.index'))
            ->assertSessionHas('status', 'Host promotion was deleted.');

        $this->assertDatabaseMissing('promotions', ['id' => $promotion->id]);
    }

    public function test_promotion_with_redemption_history_cannot_be_deleted(): void
    {
        $host = $this->user('History Owner', 'host');
        $guest = $this->user('History Redeemer', 'guest');
        $property = $this->property($host, 'History Protected House');
        $promotion = $this->promotion($host, $property, ['code' => 'PROTECTED10']);

        PromotionRedemption::create([
            'promotion_id' => $promotion->id,
            'guest_id' => $guest->id,
            'original_amount' => 10000,
            'discount_amount' => 1000,
            'final_amount' => 9000,
            'redeemed_at' => now(),
        ]);

        $this->actingAs($host)
            ->delete(route('promotions.destroy', $promotion))
            ->assertRedirect(route('promotions.show', $promotion))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('promotions', ['id' => $promotion->id]);
        $this->assertDatabaseHas('promotion_redemptions', ['promotion_id' => $promotion->id]);
    }

    public function test_host_overview_displays_metrics_derived_statuses_and_management_actions(): void
    {
        $host = $this->user('Overview Host', 'host');
        $guest = $this->user('Overview Guest', 'guest');
        $property = $this->property($host, 'Riverside Retreat');

        $active = $this->promotion($host, $property);
        $active->update([
            'name' => 'Welcome saving',
            'code' => 'WELCOME10',
            'status' => Promotion::STATUS_ACTIVE,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addWeek(),
            'usage_limit' => 20,
        ]);

        $scheduled = $this->promotion($host, $property, ['code' => 'WINTER15']);
        $scheduled->update([
            'name' => 'Winter saving',
            'status' => Promotion::STATUS_ACTIVE,
            'starts_at' => now()->addWeek(),
            'ends_at' => now()->addMonth(),
        ]);

        $expired = $this->promotion($host, $property, ['code' => 'PAST10']);
        $expired->update([
            'name' => 'Past saving',
            'status' => Promotion::STATUS_ACTIVE,
            'starts_at' => now()->subMonth(),
            'ends_at' => now()->subDay(),
        ]);

        PromotionRedemption::create([
            'promotion_id' => $active->id,
            'guest_id' => $guest->id,
            'original_amount' => 10000,
            'discount_amount' => 1000,
            'final_amount' => 9000,
            'redeemed_at' => now(),
        ]);

        $response = $this->actingAs($host)->get(route('promotions.index'));

        $response->assertOk()
            ->assertSee('Coupons &amp; seasonal discounts', false)
            ->assertSee('Active promotions')
            ->assertSee('Scheduled')
            ->assertSee('Redemptions')
            ->assertSee('Welcome saving')
            ->assertSee('Riverside Retreat')
            ->assertSee('WINTER15')
            ->assertSee('Expired')
            ->assertSee(route('promotions.create'), false)
            ->assertSee(route('promotions.edit', $active), false)
            ->assertSee(route('promotions.pause', $active), false)
            ->assertSee(route('promotions.destroy', $active), false)
            ->assertSee('Delete');

        $response->assertViewHas('overview', [
            'active' => 1,
            'scheduled' => 1,
            'redemptions' => 1,
        ]);
    }

    public function test_discounts_navigation_is_visible_only_to_hosts(): void
    {
        $host = $this->user('Navigation Host', 'host');
        $guest = $this->user('Navigation Guest', 'guest');

        $this->actingAs($host)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('promotions.index'), false)
            ->assertSee('Discounts');

        $this->actingAs($guest)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('promotions.index'), false)
            ->assertDontSee('Discounts');
    }

    public function test_create_and_edit_pages_share_the_complete_promotion_form(): void
    {
        $host = $this->user('Form Host', 'host');
        $property = $this->property($host, 'Form Cottage');
        $promotion = $this->promotion($host, $property);

        $this->actingAs($host)
            ->get(route('promotions.create'))
            ->assertOk()
            ->assertSee('Create a promotion')
            ->assertSee('Coupon code')
            ->assertSee('Seasonal discount')
            ->assertSee('Season')
            ->assertSee('Form Cottage')
            ->assertSee('Save as draft')
            ->assertSee('Activate promotion')
            ->assertDontSee('<option value="seasonal"', false);

        $this->actingAs($host)
            ->get(route('promotions.edit', $promotion))
            ->assertOk()
            ->assertSee('Edit promotion')
            ->assertSee($promotion->name)
            ->assertSee($promotion->code)
            ->assertSee('Save promotion');
    }

    public function test_host_can_store_a_seasonal_discount_with_automatic_dates(): void
    {
        CarbonImmutable::setTestNow('2026-12-01 12:00:00');

        try {
            $host = $this->user('Seasonal Store Host', 'host');
            $property = $this->property($host, 'Season House');

            $this->actingAs($host)->post(route('promotions.store'), $this->payload($property, [
                'name' => 'Winter automatic saving',
                'application_method' => Promotion::METHOD_AUTOMATIC,
                'promotion_type' => Promotion::TYPE_GENERAL,
                'season' => 'winter',
                'code' => 'IGNORED10',
                'starts_at' => '2035-01-01 00:00:00',
                'ends_at' => '2035-12-31 23:59:59',
            ]))->assertRedirect();

            $promotion = Promotion::query()->sole();
            $this->assertSame(Promotion::TYPE_SEASONAL, $promotion->promotion_type);
            $this->assertSame(Promotion::METHOD_AUTOMATIC, $promotion->application_method);
            $this->assertSame('winter', $promotion->season);
            $this->assertNull($promotion->code);
            $this->assertNull($promotion->minimum_advance_days);
            $this->assertSame('2026-12-01 00:00:00', $promotion->starts_at->format('Y-m-d H:i:s'));
            $this->assertSame('2027-02-28 23:59:59', $promotion->ends_at->format('Y-m-d H:i:s'));
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_details_page_displays_rules_performance_and_redemption_history(): void
    {
        $host = $this->user('Details Host', 'host');
        $guest = $this->user('History Guest', 'guest');
        $property = $this->property($host, 'History House');
        $promotion = $this->promotion($host, $property, [
            'name' => 'History offer',
            'code' => 'HISTORY10',
            'status' => Promotion::STATUS_ACTIVE,
        ]);

        PromotionRedemption::create([
            'promotion_id' => $promotion->id,
            'guest_id' => $guest->id,
            'original_amount' => 12000,
            'discount_amount' => 1200,
            'final_amount' => 10800,
            'redeemed_at' => now(),
        ]);

        $this->actingAs($host)
            ->get(route('promotions.show', $promotion))
            ->assertOk()
            ->assertSee('History offer')
            ->assertSee('History House')
            ->assertSee('Promotion rules')
            ->assertDontSee('Test this promotion')
            ->assertSee('Recent redemptions')
            ->assertSee('History Guest')
            ->assertSee('1,200.00')
            ->assertSee('10,800.00')
            ->assertSee(route('promotions.destroy', $promotion), false)
            ->assertSee('Delete promotion');
    }

    public function test_create_form_displays_validation_feedback_for_invalid_rules(): void
    {
        $host = $this->user('Validation Display Host', 'host');
        $property = $this->property($host, 'Validation Cottage');

        $this->actingAs($host)
            ->followingRedirects()
            ->from(route('promotions.create'))
            ->post(route('promotions.store'), $this->payload($property, [
                'discount_value' => 101,
            ]))
            ->assertOk()
            ->assertSee('Please review the highlighted fields.')
            ->assertSee('A percentage discount cannot be greater than 100.');

        $this->assertDatabaseCount('promotions', 0);
    }

    private function user(string $name, string $role): User
    {
        return $this->verifiedUser([
            'name' => $name,
            'email' => Str::slug($name).'-'.Str::uuid().'@example.test',
            'password' => 'Promotion-password-123',
            'role' => $role,
        ]);
    }

    private function property(User $host, string $title = 'Managed Home'): Property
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
        return Promotion::create(array_merge($this->payload($property), $overrides, [
            'host_id' => $host->id,
        ]));
    }

    private function payload(Property $property, array $overrides = []): array
    {
        return array_merge([
            'property_id' => $property->id,
            'name' => 'Host promotion',
            'promotion_type' => Promotion::TYPE_GENERAL,
            'application_method' => Promotion::METHOD_CODE,
            'code' => 'HOSTPROMO10',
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
