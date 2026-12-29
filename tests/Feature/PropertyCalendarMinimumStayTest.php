<?php

namespace Tests\Feature;

use App\Models\Property;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyCalendarMinimumStayTest extends TestCase
{
    use RefreshDatabase;

    public function test_host_can_update_default_and_date_specific_minimum_stay_rules(): void
    {
        $host = $this->verifiedUser([
            'name' => 'Calendar Host',
            'email' => 'cal-host@example.test',
            'role' => 'host',
            'password' => 'Password123!',
        ]);
        $property = Property::create([
            'host_id' => $host->id,
            'title' => 'Tea Garden Villa',
            'location' => 'Sreemangal',
            'nightly_rate' => 5000,
            'guest_capacity' => 4,
            'status' => 'published',
            'minimum_nights' => 1,
        ]);

        $this->actingAs($host)
            ->patch(route('properties.calendar.minimum-stay', $property), ['minimum_nights' => 2])
            ->assertRedirect();
        $this->assertSame(2, $property->fresh()->minimum_nights);

        $start = CarbonImmutable::today()->addDays(5);
        $end = $start->addDays(2);

        $this->actingAs($host)
            ->patch(route('properties.calendar.update', $property), [
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'nightly_rate' => 7000,
                'minimum_nights' => 4,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('property_calendar_days', [
            'property_id' => $property->id,
            'calendar_date' => $start->toDateString(),
            'minimum_nights' => 4,
        ]);

        $guest = $this->verifiedUser([
            'name' => 'Calendar Guest',
            'email' => 'cal-guest@example.test',
            'role' => 'guest',
            'password' => 'Password123!',
        ]);

        // 2-night stay touches the 4-night override -> rejected in quote & booking
        $this->actingAs($guest)
            ->getJson(route('properties.calendar.quote', [
                'property' => $property,
                'check_in' => $start->toDateString(),
                'check_out' => $start->addDays(2)->toDateString(),
            ]))
            ->assertOk()
            ->assertJson([
                'available' => false,
                'minimum_nights' => 4,
                'meets_minimum_stay' => false,
            ]);

        $this->actingAs($guest)
            ->post(route('properties.bookings.store', $property), [
                'check_in' => $start->toDateString(),
                'check_out' => $start->addDays(2)->toDateString(),
                'guest_count' => 2,
            ])
            ->assertSessionHasErrors('check_out');

        // 4-night stay succeeds
        $this->actingAs($guest)
            ->getJson(route('properties.calendar.quote', [
                'property' => $property,
                'check_in' => $start->toDateString(),
                'check_out' => $start->addDays(4)->toDateString(),
            ]))
            ->assertOk()
            ->assertJson([
                'available' => true,
                'minimum_nights' => 4,
                'meets_minimum_stay' => true,
            ]);

        // Clearing override restores base minimum stay (2)
        $this->actingAs($host)
            ->patch(route('properties.calendar.update', $property), [
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'clear_minimum_nights' => 1,
            ])
            ->assertRedirect();

        $this->actingAs($guest)
            ->getJson(route('properties.calendar.quote', [
                'property' => $property,
                'check_in' => $start->toDateString(),
                'check_out' => $start->addDays(2)->toDateString(),
            ]))
            ->assertOk()
            ->assertJson([
                'available' => true,
                'minimum_nights' => 2,
                'meets_minimum_stay' => true,
            ]);
    }
}
