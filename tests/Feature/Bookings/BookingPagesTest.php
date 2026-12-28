<?php

namespace Tests\Feature\Bookings;

use App\Models\Booking;
use Database\Seeders\BookingDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingPagesTest extends TestCase
{
    use BuildsBookingFixtures;
    use RefreshDatabase;

    public function test_guest_browses_published_places_only(): void
    {
        $host = $this->user('host');
        $published = $this->property($host, ['instant_book' => true]);
        $draft = $this->property($host, ['title' => 'Hidden Draft', 'status' => 'draft']);

        $this->actingAs($this->user('guest'))->get(route('properties.index'))
            ->assertOk()->assertSee('Test Cottage')->assertSee('Instant Book')->assertSee('৳5,000')->assertDontSee('Hidden Draft');
        $this->get(route('properties.show', $published))->assertOk()->assertSee('Book now')->assertSee('css/bookings.css');
        $this->get(route('properties.show', $draft))->assertForbidden();
    }

    public function test_only_guests_can_book(): void
    {
        $host = $this->user('host');
        $property = $this->property($host);

        $this->post(route('properties.bookings.store', $property), $this->stay())->assertRedirect(route('login'));
        $this->book($host, $property, $this->stay())->assertForbidden();
        $this->book($this->user('guest'), $this->property($host, ['status' => 'draft']), $this->stay())->assertForbidden();
        $this->assertDatabaseCount('bookings', 0);

        $this->actingAs($host)->get(route('properties.show', $property))->assertOk()->assertDontSee('data-booking-form');
        $this->get(route('bookings.index'))->assertForbidden();
    }

    public function test_guest_sees_only_their_own_stays(): void
    {
        $owner = $this->user('guest');
        $property = $this->property($this->user('host'));
        $this->book($owner, $property, $this->stay(5, ['guest_message' => '<b>Hello</b>']));
        $booking = $this->onlyBooking();

        $this->actingAs($owner)->get(route('bookings.index'))->assertOk()->assertSee('Test Cottage')->assertSee('status-pending', false);
        $this->get(route('bookings.show', $booking))
            ->assertOk()->assertSee('The host has until')->assertSee('<b>Hello</b>')->assertDontSee('<b>Hello</b>', false);

        $this->actingAs($this->user('guest', 'Other'))->get(route('bookings.index'))->assertOk()->assertDontSee('Test Cottage');
        $this->get(route('bookings.show', $booking))->assertForbidden();
    }

    public function test_host_can_switch_instant_book_on_and_off_in_the_listing_form(): void
    {
        $host = $this->user('host');
        $property = $this->property($host, ['status' => 'draft']);
        $listing = ['intent' => 'draft', 'title' => 'Test Cottage', 'location' => 'Dhaka', 'nightly_rate' => 5000, 'guest_capacity' => 4];

        $this->actingAs($host)->get(route('properties.edit', $property))->assertOk()->assertSee('name="instant_book"', false);
        $this->put(route('properties.update', $property), [...$listing, 'instant_book' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue($property->refresh()->instant_book);

        // A submission without the field (an older F1 form) leaves the setting alone.
        $this->put(route('properties.update', $property), $listing)->assertSessionHasNoErrors();
        $this->assertTrue($property->refresh()->instant_book);

        $this->put(route('properties.update', $property), [...$listing, 'instant_book' => '0'])->assertSessionHasNoErrors();
        $this->assertFalse($property->refresh()->instant_book);
    }

    public function test_demo_seeder_can_run_twice(): void
    {
        $this->seed(BookingDemoSeeder::class);
        $this->seed(BookingDemoSeeder::class);

        $this->assertSame(['confirmed', 'pending'], Booking::query()->orderBy('status')->pluck('status')->all());
    }
}
