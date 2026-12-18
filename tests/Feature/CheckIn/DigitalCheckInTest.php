<?php

namespace Tests\Feature\CheckIn;

use App\Models\AccessCode;
use App\Models\Booking;
use App\Models\Property;
use App\Models\User;
use App\Services\AccessCodeService;
use Database\Seeders\CheckInDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Bookings\BuildsBookingFixtures;
use Tests\TestCase;

class DigitalCheckInTest extends TestCase
{
    use BuildsBookingFixtures;
    use RefreshDatabase;

    private User $host;

    private User $guest;

    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-10 10:00:00');
        $this->host = $this->user('host');
        $this->guest = $this->user('guest');
        $this->property = $this->property($this->host, ['instant_book' => true]);
    }

    public function test_instant_book_issues_an_encrypted_code_for_the_stay(): void
    {
        $code = $this->confirmedBooking()->accessCodes()->sole();

        $this->assertMatchesRegularExpression('/\A\d{6}\z/', $code->code);
        $this->assertSame(substr($code->code, -2), $code->code_last_two);
        $this->assertStringNotContainsString($code->code, DB::table('access_codes')->value('code'));
        $this->assertArrayNotHasKey('code', $code->toArray());
        $this->assertSame('2027-01-15 14:00:00', $code->valid_from->toDateTimeString());
        $this->assertSame('2027-01-18 11:00:00', $code->valid_until->toDateTimeString());
        $this->assertNull($code->issued_by);
    }

    public function test_host_approval_issues_a_code_using_the_guide_times(): void
    {
        $this->property->update(['instant_book' => false]);
        $this->property->checkInGuide()->create(['check_in_time' => '16:00', 'check_out_time' => '10:00']);
        $booking = $this->confirmedBooking();
        $this->assertSame('pending', $booking->status);
        $this->assertDatabaseCount('access_codes', 0);

        $this->actingAs($this->host)->patch(route('host.reservations.approve', $booking))->assertSessionHasNoErrors();

        $code = $booking->accessCodes()->sole();
        $this->assertSame('2027-01-15 16:00:00', $code->valid_from->toDateTimeString());
        $this->assertSame('2027-01-18 10:00:00', $code->valid_until->toDateTimeString());
    }

    public function test_provisioning_twice_keeps_one_code_and_needs_a_confirmed_booking(): void
    {
        $service = app(AccessCodeService::class);
        $booking = $this->confirmedBooking();

        $this->assertTrue($service->provisionForBooking($booking)->is($service->provisionForBooking($booking)));
        $this->assertDatabaseCount('access_codes', 1);

        $booking->accessCodes()->delete();
        $booking->update(['status' => 'pending']);
        $this->expectException(ValidationException::class);
        $service->provisionForBooking($booking);
    }

    public function test_code_state_follows_the_clock(): void
    {
        $code = $this->confirmedBooking()->accessCode;

        foreach ([
            '2027-01-15 13:59:59' => 'scheduled',
            '2027-01-15 14:00:00' => 'active',
            '2027-01-18 10:59:59' => 'active',
            '2027-01-18 11:00:00' => 'expired',
        ] as $time => $state) {
            $this->travelTo($time);
            $this->assertSame($state, $code->state, $time);
        }

        $code->status = AccessCode::STATUS_REVOKED;
        $this->assertSame('revoked', $code->state);
    }

    public function test_host_edits_the_guide_and_existing_codes_follow_the_new_times(): void
    {
        $booking = $this->confirmedBooking();
        $this->actingAs($this->host)->get(route('properties.check-in-guide.edit', $this->property))
            ->assertOk()->assertSee('value="14:00"', false)->assertSee('value="11:00"', false);

        $this->put(route('properties.check-in-guide.update', $this->property), $this->guide())->assertSessionHasNoErrors();

        $this->assertSame('garden-pass', $this->property->checkInGuide()->sole()->wifi_password);
        $this->assertNotSame('garden-pass', DB::table('property_check_in_guides')->value('wifi_password'));
        $this->assertSame('2027-01-15 15:30:00', $booking->accessCode->valid_from->toDateTimeString());
        $this->assertSame('2027-01-18 10:00:00', $booking->accessCode->valid_until->toDateTimeString());

        $this->put(route('properties.check-in-guide.update', $this->property), $this->guide(['house_rules' => 'No shoes']))->assertSessionHasNoErrors();
        $this->assertSame('No shoes', $this->property->checkInGuide()->sole()->house_rules);
        $this->get(route('dashboard'))->assertSee(route('properties.check-in-guide.edit', $this->property));
    }

    public function test_guide_validation(): void
    {
        $this->actingAs($this->host)->from(route('properties.check-in-guide.edit', $this->property));

        foreach ([
            'check_in_time' => ['check_in_time' => '25:00'],
            'check_out_time' => ['check_out_time' => '16:00'],
            'wifi_name' => ['wifi_name' => ''],
            'house_rules' => ['house_rules' => str_repeat('x', 3001)],
        ] as $field => $change) {
            $this->put(route('properties.check-in-guide.update', $this->property), $this->guide($change))->assertSessionHasErrors($field);
        }

        $this->assertNull(session()->getOldInput('wifi_password'));
        $this->assertDatabaseCount('property_check_in_guides', 0);
    }

    public function test_booking_cut_off_uses_the_guide_time(): void
    {
        $this->travelTo('2027-01-10 15:00:00');
        $this->property->update(['instant_book' => false]);
        $this->property->checkInGuide()->create(['check_in_time' => '18:00', 'check_out_time' => '11:00']);

        $this->book($this->guest, $this->property, $this->stay(0))->assertSessionHasNoErrors();
        $booking = $this->onlyBooking();
        $this->assertSame('2027-01-10 18:00:00', $booking->expires_at->toDateTimeString());

        $this->actingAs($this->host)->patch(route('host.reservations.approve', $booking))->assertSessionHasNoErrors();
        $this->assertSame('confirmed', $booking->refresh()->status);
    }

    public function test_regenerating_revokes_the_old_code_and_issues_a_new_one(): void
    {
        $booking = $this->confirmedBooking();
        $old = $booking->accessCode;

        $this->actingAs($this->host)->post(route('host.reservations.access-code.regenerate', $booking))
            ->assertRedirect(route('host.reservations.show', $booking))->assertSessionHasNoErrors();

        $new = $booking->accessCode()->first();
        $this->assertFalse($new->is($old));
        $this->assertNotSame($old->code, $new->code);
        $this->assertSame(['scheduled', $this->host->id], [$new->state, $new->issued_by]);
        $this->assertSame('revoked', $old->refresh()->state);
        $this->assertNotNull($old->revoked_at);

        $this->get(route('host.reservations.show', $booking))->assertSee($new->code)->assertDontSee($old->code)->assertSee($old->masked_code);
        $this->actingAs($this->guest)->get(route('bookings.show', $booking))->assertSee($new->code)->assertDontSee($old->code);
    }

    public function test_revoked_code_disappears_for_the_guest_until_a_new_one_is_issued(): void
    {
        $booking = $this->confirmedBooking();
        $code = $booking->accessCode;

        $this->actingAs($this->host)->delete(route('host.reservations.access-code.revoke', $booking))->assertSessionHasNoErrors();
        $this->assertSame('revoked', $code->refresh()->state);
        $this->delete(route('host.reservations.access-code.revoke', $booking))->assertSessionHasErrors('access_code');

        $this->actingAs($this->guest)->get(route('bookings.show', $booking))
            ->assertOk()->assertDontSee($code->code)->assertSee('You have no working code right now');

        $this->actingAs($this->host)->post(route('host.reservations.access-code.regenerate', $booking))->assertSessionHasNoErrors();
        $this->assertSame('scheduled', $booking->accessCode()->first()->state);
    }

    public function test_codes_cannot_be_issued_after_the_stay_or_without_confirmation(): void
    {
        $booking = $this->confirmedBooking();
        $this->travelTo('2027-01-18 11:30:00');
        $this->actingAs($this->host)->post(route('host.reservations.access-code.regenerate', $booking))->assertSessionHasErrors('access_code');

        $this->travelTo('2027-01-10 10:00:00');
        $booking->update(['status' => 'pending']);
        $this->post(route('host.reservations.access-code.regenerate', $booking))->assertSessionHasErrors('access_code');
        $this->assertDatabaseCount('access_codes', 1);
    }

    public function test_guest_sees_the_guide_and_code_for_a_confirmed_stay(): void
    {
        $this->property->checkInGuide()->create($this->guide());
        $booking = $this->confirmedBooking();

        foreach (['bookings.show', 'bookings.check-in'] as $page) {
            $response = $this->actingAs($this->guest)->get(route($page, $booking))->assertOk()
                ->assertSee($booking->accessCode->code)->assertSee('Scheduled')->assertSee('Fri, Jan 15, 3:30 PM')
                ->assertSee('Blue gate')->assertSee('GardenWifi')->assertSee('garden-pass')->assertSee('No smoking')->assertSee('Lock the door');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        }
    }

    public function test_code_is_hidden_unless_the_booking_is_confirmed(): void
    {
        $this->property->checkInGuide()->create($this->guide());
        $booking = $this->confirmedBooking();
        $code = $booking->accessCode->code;

        foreach (['pending', 'rejected', 'cancelled'] as $status) {
            $booking->update(['status' => $status]);
            $this->actingAs($this->guest)->get(route('bookings.show', $booking))
                ->assertOk()->assertDontSee($code)->assertDontSee('garden-pass');
            $this->get(route('bookings.check-in', $booking))->assertForbidden();
        }

        // A past stay keeps its instructions but never its code.
        $booking->update(['status' => 'completed']);
        $this->get(route('bookings.check-in', $booking))->assertOk()->assertSee('Blue gate')->assertDontSee($code);
    }

    public function test_other_people_cannot_see_or_change_anything(): void
    {
        $booking = $this->confirmedBooking();

        foreach ([$this->user('host', 'Other'), $this->user('guest', 'Other')] as $outsider) {
            $this->actingAs($outsider)->get(route('bookings.show', $booking))->assertForbidden();
            $this->get(route('bookings.check-in', $booking))->assertForbidden();
            $this->get(route('host.reservations.show', $booking))->assertForbidden();
            $this->assertCannotManage($booking);
        }

        $this->actingAs($this->guest);
        $this->assertCannotManage($booking);
        $this->assertSame('scheduled', $booking->accessCode()->first()->state);
    }

    public function test_completing_a_stay_early_on_check_out_day_stops_the_code(): void
    {
        $booking = $this->confirmedBooking();
        $this->travelTo('2027-01-18 09:00:00');

        $this->actingAs($this->host)->patch(route('host.reservations.complete', $booking))->assertSessionHasNoErrors();

        $this->assertSame('revoked', $booking->accessCode->state);
    }

    public function test_demo_seeder_can_run_twice_without_restoring_revoked_codes(): void
    {
        $this->travelBack();
        $this->seed(CheckInDemoSeeder::class);
        $counts = [Booking::query()->count(), AccessCode::query()->count()];
        $this->assertContains('active', AccessCode::query()->get()->pluck('state'));
        $this->assertSame(0, Booking::query()->where('status', 'confirmed')->whereDoesntHave('accessCodes')->count());

        AccessCode::query()->update(['status' => 'revoked']);
        $this->seed(CheckInDemoSeeder::class);
        $this->assertSame($counts, [Booking::query()->count(), AccessCode::query()->count()]);
    }

    private function assertCannotManage(Booking $booking): void
    {
        $this->post(route('host.reservations.access-code.regenerate', $booking))->assertForbidden();
        $this->delete(route('host.reservations.access-code.revoke', $booking))->assertForbidden();
        $this->get(route('properties.check-in-guide.edit', $this->property))->assertForbidden();
        $this->put(route('properties.check-in-guide.update', $this->property), $this->guide())->assertForbidden();
    }

    /** Booked through F4 for Jan 15 to 18; confirmed at once unless Instant Book is off. */
    private function confirmedBooking(): Booking
    {
        $this->book($this->guest, $this->property, $this->stay())->assertSessionHasNoErrors();

        return $this->onlyBooking();
    }

    private function guide(array $overrides = []): array
    {
        return [
            'check_in_time' => '15:30', 'check_out_time' => '10:00', 'arrival_instructions' => 'Blue gate',
            'wifi_name' => 'GardenWifi', 'wifi_password' => 'garden-pass',
            'house_rules' => 'No smoking', 'departure_instructions' => 'Lock the door',
            ...$overrides,
        ];
    }
}
