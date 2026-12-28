<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GuestBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_deposit_booking_uses_calendar_prices_discounts_and_host_approval(): void
    {
        $host = $this->verifiedUser(['name' => 'Integrated Host', 'email' => 'integrated-host@example.test', 'role' => 'host', 'password' => 'Password123!']);
        $guest = $this->verifiedUser(['name' => 'Integrated Guest', 'email' => 'integrated-guest@example.test', 'role' => 'guest', 'password' => 'Password123!']);
        $property = Property::create(['host_id' => $host->id, 'title' => 'Integrated Place', 'location' => 'Dhaka', 'nightly_rate' => 5000, 'status' => 'published', 'guest_capacity' => 2, 'instant_book' => false]);
        $checkIn = now()->addDays(5)->toDateString();
        \App\Models\PropertyCalendarDay::create(['property_id' => $property->id, 'calendar_date' => $checkIn, 'nightly_rate' => 7000, 'is_available' => true]);
        \App\Models\Promotion::create(['host_id' => $host->id, 'property_id' => $property->id, 'name' => 'Automatic integration offer', 'promotion_type' => 'seasonal', 'application_method' => 'automatic', 'discount_type' => 'percentage', 'discount_value' => 20, 'minimum_nights' => 1, 'minimum_subtotal' => 0, 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth(), 'status' => 'active']);
        $this->actingAs($guest)->post('/bookings', ['property_id' => $property->id, 'check_in' => $checkIn, 'check_out' => now()->addDays(7)->toDateString(), 'guest_count' => 1])->assertRedirect('/deposits');
        $booking = Booking::where('guest_id', $guest->id)->sole();
        $this->assertSame('pending', $booking->status);
        $this->assertEquals(12000, (float) $booking->subtotal);
        $this->assertEquals(2400, (float) $booking->discount_amount);
        $this->assertEquals(9600, (float) $booking->total_amount);
        $this->assertNotNull($booking->promotionRedemption);
        $this->assertNotEmpty($booking->cancellation_policy_snapshot);
        $this->assertNull($booking->accessCode);
        $this->actingAs($host)->patch(route('host.reservations.approve', $booking))->assertRedirect();
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertNotNull($booking->fresh()->accessCode);
    }

    public function test_guest_can_book_published_property_and_appear_in_host_deposit_and_earnings(): void
    {
        $host = $this->verifiedUser([
            'name' => 'Booking Host',
            'email' => 'booking-host@example.test',
            'role' => 'host',
            'password' => Hash::make('Password123!'),
        ]);
        $guest = $this->verifiedUser([
            'name' => 'New Guest',
            'email' => 'new-guest@example.test',
            'role' => 'guest',
            'password' => Hash::make('Password123!'),
        ]);
        $property = Property::create([
            'host_id' => $host->id,
            'title' => 'Baridhara Courtyard',
            'location' => 'Baridhara, Dhaka',
            'nightly_rate' => 5000,
            'status' => 'published',
            'guest_capacity' => 4,
            'instant_book' => true,
        ]);

        $this->actingAs($guest)
            ->get('/deposits')
            ->assertOk()
            ->assertSee('Book a stay')
            ->assertSee('Baridhara Courtyard');

        $this->actingAs($guest)
            ->post('/bookings', [
                'property_id' => $property->id,
                'check_in' => now()->addDays(2)->toDateString(),
                'check_out' => now()->addDays(5)->toDateString(),
                'guest_count' => 2,
            ])
            ->assertRedirect('/deposits');

        $booking = Booking::where('guest_id', $guest->id)->sole();
        $this->assertSame('confirmed', $booking->status);
        $this->assertEquals(15000.00, (float) $booking->total_amount);

        // Host immediately sees the new booking in Security Deposits and Earnings
        $this->actingAs($host)->get('/deposits')->assertOk()->assertSee('New Guest');
        $this->actingAs($host)->get('/earnings')->assertOk()->assertSee('Baridhara Courtyard');
    }

    public function test_guest_cannot_exceed_property_capacity(): void
    {
        $host = $this->verifiedUser([
            'name' => 'Cap Host',
            'email' => 'cap-host@example.test',
            'role' => 'host',
            'password' => Hash::make('Password123!'),
        ]);
        $guest = $this->verifiedUser([
            'name' => 'Cap Guest',
            'email' => 'cap-guest@example.test',
            'role' => 'guest',
            'password' => Hash::make('Password123!'),
        ]);
        $property = Property::create([
            'host_id' => $host->id,
            'title' => 'Studio Room',
            'location' => 'Dhanmondi',
            'nightly_rate' => 3000,
            'status' => 'published',
            'guest_capacity' => 2,
        ]);

        $this->actingAs($guest)
            ->post('/bookings', [
                'property_id' => $property->id,
                'check_in' => now()->addDays(2)->toDateString(),
                'check_out' => now()->addDays(4)->toDateString(),
                'guest_count' => 5,
            ])
            ->assertSessionHasErrors('guest_count');
    }
}
