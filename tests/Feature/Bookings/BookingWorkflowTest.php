<?php

namespace Tests\Feature\Bookings;

use App\Models\Booking;
use App\Models\PromotionRedemption;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingWorkflowTest extends TestCase
{
    use BuildsBookingFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-10 10:00:00');
    }

    public function test_instant_book_confirms_the_stay_immediately(): void
    {
        $guest = $this->user('guest');
        $property = $this->property($this->user('host'), ['instant_book' => true]);

        $response = $this->book($guest, $property, $this->stay(5, ['guest_message' => ' Arriving late ']));

        $booking = $this->onlyBooking();
        $response->assertRedirect(route('bookings.show', $booking))->assertSessionHas('status', 'Your stay is confirmed.');
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame('2027-01-10 10:00:00', $booking->confirmed_at->toDateTimeString());
        $this->assertNull($booking->expires_at);
        $this->assertSame('Arriving late', $booking->guest_message);
        $this->assertSame('15000.00', $booking->total_amount);
    }

    public function test_request_waits_for_the_host_for_24_hours(): void
    {
        $property = $this->property($this->user('host'));

        $this->book($this->user('guest'), $property, $this->stay())->assertSessionHasNoErrors();

        $booking = $this->onlyBooking();
        $this->assertSame('pending', $booking->status);
        $this->assertNull($booking->confirmed_at);
        $this->assertSame('2027-01-11 10:00:00', $booking->expires_at->toDateTimeString());
    }

    public function test_request_expires_at_check_in_when_that_is_sooner(): void
    {
        $property = $this->property($this->user('host'));

        $this->book($this->user('guest'), $property, $this->stay(0))->assertSessionHasNoErrors();

        $this->assertSame('2027-01-10 14:00:00', $this->onlyBooking()->expires_at->toDateTimeString());
    }

    public function test_same_day_request_after_check_in_time_needs_instant_book(): void
    {
        $this->travelTo('2027-01-10 15:00:00');
        $guest = $this->user('guest');
        $host = $this->user('host');

        $this->book($guest, $this->property($host), $this->stay(0))->assertSessionHasErrors('check_in');
        $this->assertDatabaseCount('bookings', 0);

        $this->book($guest, $this->property($host, ['instant_book' => true]), $this->stay(0))->assertSessionHasNoErrors();
    }

    public function test_price_uses_calendar_rates_and_records_the_coupon(): void
    {
        $guest = $this->user('guest');
        $property = $this->property($this->user('host'));
        $promotion = $this->coupon($property);
        $property->calendarDays()->create(['calendar_date' => '2027-01-16', 'is_available' => true, 'nightly_rate' => 8000]);
        $stay = $this->stay(5, ['coupon_code' => ' save10 ', 'total_amount' => 1, 'status' => 'confirmed']);

        $this->actingAs($guest)->getJson(route('bookings.quote', [$property, ...$stay]))
            ->assertOk()
            ->assertJson(['available' => true, 'nights' => 3, 'subtotal' => 18000, 'discount_amount' => 1800, 'total' => 16200]);
        $this->assertDatabaseCount('bookings', 0);

        $this->book($guest, $property, $stay)->assertSessionHasNoErrors();

        $booking = $this->onlyBooking();
        $this->assertSame(
            ['pending', '18000.00', '1800.00', '16200.00'],
            [$booking->status, $booking->subtotal, $booking->discount_amount, $booking->total_amount],
        );
        $this->assertDatabaseHas('promotion_redemptions', [
            'promotion_id' => $promotion->id, 'booking_id' => $booking->id, 'guest_id' => $guest->id, 'final_amount' => 16200,
        ]);
    }

    public function test_a_coupon_that_does_not_apply_stops_the_booking(): void
    {
        $guest = $this->user('guest');
        $property = $this->property($this->user('host'));
        $this->coupon($property, ['usage_limit' => 1]);

        $this->book($guest, $property, $this->stay(5, ['coupon_code' => 'UNKNOWN']))->assertSessionHasErrors('coupon_code');
        $this->assertDatabaseCount('bookings', 0);

        $this->book($guest, $property, $this->stay(5, ['coupon_code' => 'SAVE10']))->assertSessionHasNoErrors();
        $this->book($guest, $property, $this->stay(20, ['coupon_code' => 'SAVE10']))->assertSessionHasErrors('coupon_code');
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_held_or_blocked_nights_cannot_be_booked_but_same_day_turnover_can(): void
    {
        $guest = $this->user('guest');
        $property = $this->property($this->user('host'));
        $property->calendarDays()->create(['calendar_date' => today()->addDays(30), 'is_available' => false]);
        $this->book($guest, $property, $this->stay(5));

        $this->book($guest, $property, $this->stay(7))->assertSessionHasErrors('check_in');
        $this->book($guest, $property, $this->stay(29))->assertSessionHasErrors('check_in');
        $this->assertDatabaseCount('bookings', 1);

        $this->book($guest, $property, $this->stay(8))->assertSessionHasNoErrors();
    }

    public function test_invalid_stays_are_rejected(): void
    {
        $guest = $this->user('guest');
        $property = $this->property($this->user('host'));

        $this->book($guest, $property, $this->stay(5, ['guest_count' => 5]))->assertSessionHasErrors('guest_count');
        $this->book($guest, $property, $this->stay(-1))->assertSessionHasErrors('check_in');
        $this->book($guest, $property, $this->stay(5, ['check_out' => today()->addDays(5)->toDateString()]))->assertSessionHasErrors('check_out');
        $this->book($guest, $property, $this->stay(5, ['check_out' => today()->addDays(66)->toDateString()]))->assertSessionHasErrors('check_out');
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_overdue_request_frees_its_dates_and_coupon(): void
    {
        $guest = $this->user('guest');
        $property = $this->property($this->user('host'));
        $this->coupon($property, ['usage_limit' => 1]);
        $stay = $this->stay(5, ['coupon_code' => 'SAVE10']);
        $this->book($guest, $property, $stay);
        $first = $this->onlyBooking();

        $this->travelTo('2027-01-11 10:00:00');
        $this->book($this->user('guest', 'Second'), $property, $stay)->assertSessionHasNoErrors();

        $this->assertSame('cancelled', $first->refresh()->status);
        $this->assertTrue($first->request_expired);
        $this->assertSame(1, PromotionRedemption::query()->count());
        $this->assertNull($first->promotionRedemption);
    }

    public function test_expiry_command_only_cancels_overdue_requests(): void
    {
        $guest = $this->user('guest');
        $host = $this->user('host');
        $this->book($guest, $this->property($host), $this->stay());
        $this->book($guest, $this->property($host, ['instant_book' => true]), $this->stay());

        $this->artisan('bookings:expire-requests')->expectsOutputToContain('0 overdue')->assertSuccessful();
        $this->travel(25)->hours();
        $this->artisan('bookings:expire-requests')->expectsOutputToContain('1 overdue')->assertSuccessful();

        $this->assertSame(['cancelled', 'confirmed'], Booking::query()->orderBy('id')->pluck('status')->all());
    }
}
