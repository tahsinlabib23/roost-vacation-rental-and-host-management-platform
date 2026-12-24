<?php

namespace Tests\Feature\Promotions;

use App\Models\Promotion;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class GuestPromotionPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_the_preview_and_only_published_properties_are_listed(): void
    {
        $host = $this->user('Preview Listing Host', 'host');
        $guest = $this->user('Preview Listing Guest', 'guest');
        $published = $this->property($host, 'Published Cottage');
        $this->property($host, 'Hidden Cottage', 'draft');

        $this->actingAs($guest)
            ->get(route('discount-preview.index'))
            ->assertOk()
            ->assertSee('Check your discount')
            ->assertSee('Preview price and savings')
            ->assertSee('Published Cottage')
            ->assertDontSee('Hidden Cottage')
            ->assertSee('Discount preview')
            ->assertSee('This is a price preview only')
            ->assertSee('type="search"', false)
            ->assertSee('role="combobox"', false)
            ->assertSee('role="listbox"', false)
            ->assertDontSee('<datalist', false)
            ->assertSee('name="property_id" type="hidden" value=""', false)
            ->assertSee('name="check_in" type="date" value=""', false)
            ->assertSee('name="check_out" type="date" value=""', false)
            ->assertDontSee('Selected place')
            ->assertViewHas('property', null);

        $this->actingAs($host)
            ->get(route('discount-preview.index'))
            ->assertForbidden();
    }

    public function test_guest_coupon_preview_uses_server_calculated_subtotal_without_redeeming(): void
    {
        $host = $this->user('Coupon Preview Host', 'host');
        $guest = $this->user('Coupon Preview Guest', 'guest');
        $property = $this->property($host, 'Coupon Cottage');
        $this->promotion($host, $property, [
            'name' => 'Guest ten percent',
            'code' => 'GUEST10',
            'discount_value' => 10,
        ]);

        $response = $this->actingAs($guest)->post(route('discount-preview.apply'), [
            'property_id' => $property->id,
            'check_in' => now()->addDays(7)->format('Y-m-d'),
            'check_out' => now()->addDays(10)->format('Y-m-d'),
            'coupon_code' => ' guest10 ',
            'base_subtotal' => 1,
        ]);

        $response->assertRedirect(route('discount-preview.index', ['property_id' => $property->id]))
            ->assertSessionHas('guest_promotion_preview', function (array $result): bool {
                return $result['eligible'] === true
                    && $result['promotion_name'] === 'Guest ten percent'
                    && $result['nights'] === 3
                    && $result['original_amount'] === 15000.0
                    && $result['discount_amount'] === 1500.0
                    && $result['final_amount'] === 13500.0;
            });

        $this->actingAs($guest)
            ->get(route('discount-preview.index', ['property_id' => $property->id]))
            ->assertOk()
            ->assertSee('Selected place')
            ->assertSee('Coupon Cottage')
            ->assertSee('3 nights')
            ->assertSee('Your discount is ready');

        $this->assertDatabaseCount('promotion_redemptions', 0);
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_exact_property_selection_is_recovered_when_the_hidden_id_is_lost(): void
    {
        $host = $this->user('Recovered Selection Host', 'host');
        $guest = $this->user('Recovered Selection Guest', 'guest');
        $property = $this->property($host, 'Recovered Cottage');
        $this->promotion($host, $property, [
            'name' => 'Recovered coupon',
            'code' => 'RECOVER10',
        ]);

        $this->actingAs($guest)->post(route('discount-preview.apply'), [
            'property_search' => 'Recovered Cottage — Dhaka',
            'property_id' => '',
            'check_in' => now()->addDays(7)->format('Y-m-d'),
            'check_out' => now()->addDays(9)->format('Y-m-d'),
            'coupon_code' => 'RECOVER10',
        ])->assertRedirect(route('discount-preview.index', ['property_id' => $property->id]))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('guest_promotion_preview', fn (array $result): bool =>
                $result['eligible'] === true
                && $result['promotion_name'] === 'Recovered coupon'
            );
    }

    public function test_automatic_seasonal_discount_is_checked_without_a_coupon(): void
    {
        $host = $this->user('Season Host', 'host');
        $guest = $this->user('Season Guest', 'guest');
        $property = $this->property($host, 'Season Cottage');
        $this->promotion($host, $property, [
            'name' => 'Season saving',
            'code' => null,
            'promotion_type' => Promotion::TYPE_SEASONAL,
            'application_method' => Promotion::METHOD_AUTOMATIC,
            'discount_value' => 20,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
        ]);

        $this->actingAs($guest)->post(route('discount-preview.apply'), [
            'property_id' => $property->id,
            'check_in' => now()->addDays(7)->format('Y-m-d'),
            'check_out' => now()->addDays(10)->format('Y-m-d'),
            'coupon_code' => '',
        ])->assertSessionHas('guest_promotion_preview', function (array $result): bool {
            return $result['eligible'] === true
                && $result['promotion_name'] === 'Season saving'
                && $result['discount_amount'] === 3000.0
                && $result['final_amount'] === 12000.0;
        });

        $this->assertDatabaseCount('promotion_redemptions', 0);
    }

    public function test_invalid_coupon_and_unpublished_property_are_handled_safely(): void
    {
        $host = $this->user('Safe Preview Host', 'host');
        $guest = $this->user('Safe Preview Guest', 'guest');
        $published = $this->property($host, 'Safe Cottage');
        $unpublished = $this->property($host, 'Private Cottage', 'draft');
        $payload = [
            'check_in' => now()->addDays(7)->format('Y-m-d'),
            'check_out' => now()->addDays(10)->format('Y-m-d'),
            'coupon_code' => 'NOTFOUND',
        ];

        $this->actingAs($guest)->post(route('discount-preview.apply'), array_merge($payload, [
            'property_id' => $published->id,
        ]))->assertSessionHas('guest_promotion_preview', function (array $result): bool {
            return $result['eligible'] === false
                && $result['discount_amount'] === 0.0
                && str_contains($result['explanation'], 'not found');
        });

        $this->actingAs($guest)->post(route('discount-preview.apply'), array_merge($payload, [
            'property_id' => $unpublished->id,
        ]))->assertSessionHasErrors('property_id');

        $this->actingAs($host)->post(route('discount-preview.apply'), array_merge($payload, [
            'property_id' => $published->id,
        ]))->assertForbidden();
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

    private function property(User $host, string $title, string $status = 'published'): Property
    {
        return Property::create([
            'host_id' => $host->id,
            'title' => $title,
            'location' => 'Dhaka',
            'nightly_rate' => 5000,
            'status' => $status,
            'guest_capacity' => 4,
        ]);
    }

    private function promotion(User $host, Property $property, array $overrides = []): Promotion
    {
        return Promotion::create(array_merge([
            'host_id' => $host->id,
            'property_id' => $property->id,
            'name' => 'Guest preview promotion',
            'code' => 'PREVIEW10',
            'promotion_type' => Promotion::TYPE_GENERAL,
            'application_method' => Promotion::METHOD_CODE,
            'discount_type' => Promotion::DISCOUNT_PERCENTAGE,
            'discount_value' => 10,
            'minimum_nights' => 1,
            'minimum_subtotal' => 0,
            'status' => Promotion::STATUS_ACTIVE,
        ], $overrides));
    }
}
