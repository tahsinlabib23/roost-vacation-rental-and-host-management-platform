<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\AmenityCategory;
use App\Models\Booking;
use App\Models\Property;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyAdvancedSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_filter_by_keyword_capacity_price_amenities_dates_and_geo_radius(): void
    {
        $host = $this->verifiedUser([
            'name' => 'Search Host',
            'email' => 'search-host@example.test',
            'role' => 'host',
            'password' => 'Password123!',
        ]);
        $guest = $this->verifiedUser([
            'name' => 'Search Guest',
            'email' => 'search-guest@example.test',
            'role' => 'guest',
            'password' => 'Password123!',
        ]);

        $category = AmenityCategory::firstOrCreate(
            ['slug' => 'test-safety'],
            ['name' => 'Test Safety', 'is_active' => true, 'sort_order' => 1]
        );
        $wifi = Amenity::firstOrCreate(
            ['slug' => 'test-wifi'],
            ['category_id' => $category->id, 'name' => 'Test WiFi', 'is_active' => true, 'sort_order' => 1]
        );
        $alarm = Amenity::firstOrCreate(
            ['slug' => 'test-alarm'],
            ['category_id' => $category->id, 'name' => 'Test Smoke Alarm', 'is_active' => true, 'sort_order' => 2]
        );

        $gulshan = Property::create([
            'host_id' => $host->id,
            'title' => 'Gulshan Lake Suite',
            'location' => 'Gulshan, Dhaka',
            'latitude' => 23.7925,
            'longitude' => 90.4078,
            'nightly_rate' => 6000,
            'guest_capacity' => 4,
            'minimum_nights' => 2,
            'instant_book' => true,
            'status' => 'published',
        ]);
        $gulshan->amenities()->sync([$wifi->id, $alarm->id]);

        $coxs = Property::create([
            'host_id' => $host->id,
            'title' => 'Inani Sea Villa',
            'location' => "Cox's Bazar",
            'latitude' => 21.1869,
            'longitude' => 92.0544,
            'nightly_rate' => 12000,
            'guest_capacity' => 6,
            'minimum_nights' => 1,
            'instant_book' => false,
            'status' => 'published',
        ]);
        $coxs->amenities()->sync([$wifi->id]);

        $checkIn = CarbonImmutable::today()->addDays(10);
        $checkOut = $checkIn->addDays(2);

        // Geo preset search near Gulshan within 10 km
        $this->actingAs($guest)
            ->get(route('properties.index', ['area' => 'gulshan', 'radius_km' => 10]))
            ->assertOk()
            ->assertSee('Gulshan Lake Suite')
            ->assertDontSee('Inani Sea Villa');

        // Amenity AND filter + price cap + instant book
        $this->actingAs($guest)
            ->get(route('properties.index', [
                'min_price' => 4000,
                'max_price' => 7000,
                'guests' => 4,
                'instant_book' => 1,
                'amenities' => [$wifi->id, $alarm->id],
            ]))
            ->assertOk()
            ->assertSee('Gulshan Lake Suite')
            ->assertDontSee('Inani Sea Villa');

        // Minimum stay exclusion (1-night search hides Gulshan's 2-night minimum)
        $this->actingAs($guest)
            ->get(route('properties.index', [
                'check_in' => $checkIn->toDateString(),
                'check_out' => $checkIn->addDay()->toDateString(),
            ]))
            ->assertOk()
            ->assertDontSee('Gulshan Lake Suite')
            ->assertSee('Inani Sea Villa');

        // Overlapping booking hides Gulshan
        Booking::create([
            'property_id' => $gulshan->id,
            'guest_id' => $guest->id,
            'check_in' => $checkIn->toDateString(),
            'check_out' => $checkOut->toDateString(),
            'guest_count' => 2,
            'total_amount' => 12000,
            'status' => Booking::STATUS_CONFIRMED,
        ]);

        $this->actingAs($guest)
            ->get(route('properties.index', [
                'check_in' => $checkIn->toDateString(),
                'check_out' => $checkOut->toDateString(),
            ]))
            ->assertOk()
            ->assertDontSee('Gulshan Lake Suite');
    }
}
