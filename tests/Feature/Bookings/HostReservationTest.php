<?php

namespace Tests\Feature\Bookings;

use App\Models\Booking;
use App\Models\Property;
use App\Models\User;
use Database\Seeders\ReservationDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HostReservationTest extends TestCase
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
        $this->property = $this->property($this->host);
    }

    public function test_only_the_propertys_host_can_see_or_act_on_a_reservation(): void
    {
        $booking = $this->request();

        foreach ([$this->user('host', 'Other'), $this->guest] as $outsider) {
            $this->actingAs($outsider)->get(route('host.reservations.show', $booking))->assertForbidden();
            $this->act('approve', $booking, $outsider)->assertForbidden();
            $this->act('reject', $booking, $outsider, ['decline_reason' => 'No'])->assertForbidden();
            $this->act('complete', $booking, $outsider)->assertForbidden();
        }

        $this->actingAs($this->guest)->get(route('host.reservations.index'))->assertForbidden();
        $this->assertSame('pending', $booking->refresh()->status);
    }

    public function test_list_filters_the_hosts_own_reservations(): void
    {
        $second = $this->property($this->host, ['title' => 'Second Place']);
        $other = $this->property($this->user('host', 'Other'), ['title' => 'Not Mine']);
        $pending = $this->request();
        $confirmed = $this->booking('confirmed', 10, $second);
        $foreign = $this->booking('pending', 10, $other);
        $ids = fn (array $query): array => $this->actingAs($this->host)
            ->get(route('host.reservations.index', $query))->assertOk()
            ->viewData('reservations')->pluck('id')->all();

        $this->assertSame([$pending->id, $confirmed->id], $ids([]));
        $this->assertSame([$confirmed->id], $ids(['status' => 'confirmed']));
        $this->assertSame([$pending->id], $ids(['status' => 'all', 'property' => $this->property->id]));
        $this->get(route('host.reservations.index', ['property' => $other->id]))->assertSessionHasErrors('property');
        $this->get(route('host.reservations.index'))->assertSee('Answer by Jan 11, 10:00 AM')->assertDontSee('Not Mine')
            ->assertViewHas('stats', ['pending' => 1, 'upcoming' => 1, 'to_complete' => 0, 'completed' => 0]);
        $this->assertNotContains($foreign->id, $ids([]));
    }

    public function test_detail_shows_price_and_guest_profile(): void
    {
        $this->coupon($this->property);
        $booking = $this->request(['coupon_code' => 'SAVE10', 'guest_message' => 'Arriving at five']);
        foreach ([5, 4] as $index => $rating) {
            $past = $this->booking('completed', -20 - $index * 5);
            $past->reviews()->create([
                'property_id' => $this->property->id, 'reviewer_id' => $this->host->id, 'reviewee_id' => $this->guest->id,
                'reviewer_role' => 'host', 'guest_rating' => $rating, 'guest_review' => "Review worth $rating",
            ]);
        }

        $this->actingAs($this->host)->get(route('host.reservations.show', $booking))->assertOk()
            ->assertSee('৳15,000.00')->assertSee('SAVE10')->assertSee('৳13,500.00')->assertSee('Arriving at five')
            ->assertSee($this->guest->email)->assertSee('January 2027')->assertSee('4.5 / 5')->assertSee('Review worth 4')
            ->assertViewHas('guestProfile', fn (array $profile): bool => $profile['completed_stays'] === 2 && $profile['review_count'] === 2);
    }

    public function test_host_approves_a_pending_request(): void
    {
        $booking = $this->request();

        $this->act('approve', $booking)->assertRedirect(route('host.reservations.show', $booking))->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame('2027-01-10 10:00:00', $booking->confirmed_at->toDateTimeString());
        $this->assertSame('2027-01-10 10:00:00', $booking->decided_at->toDateTimeString());

        $this->act('approve', $booking)->assertSessionHasErrors('reservation');
        $this->act('reject', $booking, null, ['decline_reason' => 'Changed my mind'])->assertSessionHasErrors('reservation');
        $this->assertSame('confirmed', $booking->refresh()->status);
    }

    public function test_approval_is_refused_when_another_booking_overlaps(): void
    {
        foreach (['confirmed', 'pending'] as $status) {
            $booking = $this->request();
            $other = $this->booking($status, 7);

            $this->act('approve', $booking)->assertSessionHasErrors('reservation');
            $this->assertSame('pending', $booking->refresh()->status);

            Booking::query()->whereKey([$booking->id, $other->id])->delete();
        }
    }

    public function test_neighbouring_and_released_bookings_do_not_stop_approval(): void
    {
        $booking = $this->request();
        $this->booking('confirmed', 2);
        $this->booking('confirmed', 8);
        $this->booking('cancelled', 5);
        $this->booking('rejected', 5);
        $this->booking('pending', 5, null, ['expires_at' => now()->subMinute()]);

        $this->act('approve', $booking)->assertSessionHasNoErrors();
        $this->assertSame('confirmed', $booking->refresh()->status);
    }

    public function test_approval_is_refused_when_the_host_blocked_a_night(): void
    {
        $booking = $this->request();
        $day = $this->property->calendarDays()->create(['calendar_date' => '2027-01-17', 'is_available' => false]);

        $this->act('approve', $booking)->assertSessionHasErrors('reservation');
        $this->assertSame('pending', $booking->refresh()->status);

        // A block starting on the check-out date does not touch the stay.
        $day->update(['calendar_date' => '2027-01-18']);
        $this->act('approve', $booking)->assertSessionHasNoErrors();
    }

    public function test_rejecting_saves_the_reason_and_frees_the_coupon_and_dates(): void
    {
        $this->coupon($this->property, ['usage_limit' => 1]);
        $booking = $this->request(['coupon_code' => 'SAVE10']);
        $this->assertDatabaseCount('promotion_redemptions', 1);

        $this->act('reject', $booking, null, ['decline_reason' => '  '])->assertSessionHasErrors('decline_reason');
        $this->act('reject', $booking, null, ['decline_reason' => str_repeat('x', 501)])->assertSessionHasErrors('decline_reason');
        $this->assertSame('pending', $booking->refresh()->status);

        $this->act('reject', $booking, null, ['decline_reason' => 'Repairs that week'])->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame(['rejected', 'Repairs that week'], [$booking->status, $booking->decline_reason]);
        $this->assertNotNull($booking->decided_at);
        $this->assertNull($booking->confirmed_at);
        $this->assertDatabaseCount('promotion_redemptions', 0);

        $this->actingAs($this->guest)->get(route('bookings.show', $booking))->assertOk()->assertSee('Repairs that week');
        $this->request(['coupon_code' => 'SAVE10']);
        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_an_expired_request_cannot_be_approved_or_rejected(): void
    {
        $this->coupon($this->property);
        $booking = $this->request(['coupon_code' => 'SAVE10']);
        $this->travel(24)->hours();

        $this->act('approve', $booking)->assertSessionHasErrors('reservation');
        $this->act('reject', $booking, null, ['decline_reason' => 'Too late'])->assertSessionHasErrors('reservation');

        $booking->refresh();
        $this->assertSame(['cancelled', null, null], [$booking->status, $booking->decided_at, $booking->decline_reason]);
        $this->assertDatabaseCount('promotion_redemptions', 0);
    }

    public function test_a_stay_can_be_completed_from_its_check_out_date(): void
    {
        $future = $this->booking('confirmed', 5);
        $staying = $this->booking('confirmed', -2);
        $leaving = $this->booking('confirmed', -3);
        $pending = $this->booking('pending', -10);

        foreach ([$future, $staying, $pending] as $booking) {
            $this->act('complete', $booking)->assertSessionHasErrors('reservation');
            $this->assertNotSame('completed', $booking->refresh()->status);
        }

        $this->act('complete', $leaving)->assertSessionHasNoErrors();
        $this->assertSame('completed', $leaving->refresh()->status);

        // F10 opens reviews the day after check-out.
        $this->travel(1)->days();
        $this->actingAs($this->guest)->get(route('reviews.create', $leaving))->assertOk()->assertViewHas('unavailableReason', null);
    }

    public function test_dashboard_links_to_the_reservation_pages(): void
    {
        $booking = $this->request();

        $this->actingAs($this->host)->get(route('dashboard'))->assertOk()
            ->assertSee('href="'.route('host.reservations.show', $booking).'"', false)
            ->assertSee('href="'.route('host.reservations.index').'"', false);
    }

    public function test_demo_seeder_can_run_twice(): void
    {
        $this->travelBack();
        $this->seed(ReservationDemoSeeder::class);
        $count = Booking::query()->count();
        $this->seed(ReservationDemoSeeder::class);

        $this->assertSame($count, Booking::query()->count());
        $host = User::query()->where('email', 'f4.host1@example.test')->sole();
        $this->verifyUserFixture($host);
        $this->actingAs($host)->get(route('host.reservations.index'))->assertOk()
            ->assertViewHas('stats', ['pending' => 2, 'upcoming' => 1, 'to_complete' => 1, 'completed' => 2]);
        foreach ($host->properties()->with('bookings')->get()->pluck('bookings')->flatten() as $booking) {
            $this->get(route('host.reservations.show', $booking))->assertOk();
        }
    }

    /** A real request made through the F4 workflow, for nights Jan 15 to 18. */
    private function request(array $overrides = []): Booking
    {
        $this->book($this->guest, $this->property, $this->stay(5, $overrides))->assertSessionHasNoErrors();

        return Booking::query()->latest('id')->firstOrFail();
    }

    /** A three-night booking saved directly, for states the workflow cannot reach. */
    private function booking(string $status, int $startsIn, ?Property $property = null, array $overrides = []): Booking
    {
        return Booking::query()->create([
            'property_id' => ($property ?? $this->property)->id,
            'guest_id' => $this->guest->id,
            'status' => $status,
            'total_amount' => 15000,
            ...$this->stay($startsIn),
            ...$overrides,
        ]);
    }

    private function act(string $action, Booking $booking, ?User $user = null, array $data = [])
    {
        return $this->actingAs($user ?? $this->host)
            ->from(route('host.reservations.show', $booking))
            ->patch(route("host.reservations.$action", $booking), $data);
    }
}
