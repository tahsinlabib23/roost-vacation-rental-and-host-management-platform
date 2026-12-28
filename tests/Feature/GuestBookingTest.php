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

    public function test_guest_can_book_published_property_and_appear_in_host_deposit_and_earnings(): void
    {
        $host = User::create([
            'name' => 'Booking Host',
            'email' => 'booking-host@example.test',
            'role' => 'host',
            'password' => Hash::make('Password123!'),
        ]);
        $guest = User::create([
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
        $host = User::create([
            'name' => 'Cap Host',
            'email' => 'cap-host@example.test',
            'role' => 'host',
            'password' => Hash::make('Password123!'),
        ]);
        $guest = User::create([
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
