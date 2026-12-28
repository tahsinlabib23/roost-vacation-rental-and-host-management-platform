<?php

namespace Tests\Feature\Promotions;

use App\Models\Promotion;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BookingPromotionQuoteTest extends TestCase
{
    use RefreshDatabase;

    private function dates(): array
    {
        return ['check_in'=>now()->addDays(7)->toDateString(), 'check_out'=>now()->addDays(10)->toDateString(), 'guest_count'=>2];
    }

    public function test_standalone_page_is_removed_and_booking_form_keeps_coupon_entry(): void
    {
        $host=$this->user('Booking Host','host');
        $guest=$this->user('Booking Guest','guest');
        $property=$this->property($host,'Coupon Cottage');
        $this->actingAs($guest)->get('/discount-preview')->assertNotFound();
        $this->post('/discount-preview')->assertNotFound();
        $this->get(route('properties.show',$property))->assertOk()->assertSee('name="coupon_code"',false)->assertDontSee('Price preview');
    }

    public function test_booking_quote_calculates_coupon_on_server_without_redeeming(): void
    {
        $host=$this->user('Coupon Host','host');$guest=$this->user('Coupon Guest','guest');
        $property=$this->property($host,'Coupon Cottage');
        $this->promotion($host,$property,['code'=>'BOOK10','discount_value'=>10]);
        $this->actingAs($guest)->getJson(route('bookings.quote',['property'=>$property]+$this->dates()+['coupon_code'=>' book10 ','base_subtotal'=>1]))->assertOk()->assertJsonPath('subtotal',15000)->assertJsonPath('discount_amount',1500)->assertJsonPath('total',13500);
        $this->assertDatabaseCount('bookings',0);$this->assertDatabaseCount('promotion_redemptions',0);
        $this->post(route('properties.bookings.store',$property),$this->dates()+['coupon_code'=>'BOOK10'])->assertRedirect();
        $this->assertDatabaseHas('bookings',['guest_id'=>$guest->id,'discount_amount'=>'1500.00','total_amount'=>'13500.00']);
        $this->assertDatabaseCount('promotion_redemptions',1);
    }

    public function test_automatic_seasonal_discount_works_without_coupon_and_is_saved_in_booking(): void
    {
        $host=$this->user('Season Host','host');$guest=$this->user('Season Guest','guest');
        $property=$this->property($host,'Season Cottage');
        $this->promotion($host,$property,['name'=>'Season saving','code'=>null,'promotion_type'=>Promotion::TYPE_SEASONAL,'application_method'=>Promotion::METHOD_AUTOMATIC,'discount_value'=>20,'starts_at'=>now()->subDay(),'ends_at'=>now()->addMonth()]);
        $this->actingAs($guest)->getJson(route('bookings.quote',['property'=>$property]+$this->dates()))->assertOk()->assertJsonPath('discount_amount',3000)->assertJsonPath('total',12000);
        $this->assertDatabaseCount('promotion_redemptions',0);
        $this->post(route('properties.bookings.store',$property),$this->dates())->assertRedirect();
        $this->assertDatabaseHas('bookings',['guest_id'=>$guest->id,'discount_amount'=>'3000.00','total_amount'=>'12000.00']);
        $this->assertDatabaseCount('promotion_redemptions',1);
    }

    public function test_invalid_codes_private_properties_and_host_booking_quotes_are_handled(): void
    {
        $host=$this->user('Safe Host','host');$guest=$this->user('Safe Guest','guest');
        $property=$this->property($host,'Public Cottage');$private=$this->property($host,'Private Cottage','draft');
        $this->actingAs($guest)->getJson(route('bookings.quote',['property'=>$property]+$this->dates()+['coupon_code'=>'NOTFOUND']))->assertOk()->assertJsonPath('discount_amount',0)->assertJsonPath('total',15000);
        $this->getJson(route('bookings.quote',['property'=>$private]+$this->dates()))->assertForbidden();
        $this->actingAs($host)->getJson(route('bookings.quote',['property'=>$property]+$this->dates()))->assertForbidden();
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
