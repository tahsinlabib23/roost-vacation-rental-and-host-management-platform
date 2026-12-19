<?php

namespace Tests\Feature\Notifications;

use App\Models\Booking;
use App\Models\Property;
use App\Models\StayReminder;
use App\Models\User;
use App\Notifications\CheckInReminderNotification;
use App\Notifications\DepartureGuidelinesNotification;
use App\Notifications\HouseGuidebookNotification;
use App\Services\AccessCodeService;
use App\Services\StayReminderService;
use Database\Seeders\StayReminderDemoSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Mail\Events\MessageSending;
use RuntimeException;
use Tests\Feature\Bookings\BuildsBookingFixtures;
use Tests\TestCase;

class StayReminderTest extends TestCase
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
        $this->property = $this->property($this->host, ['instant_book' => true, 'location' => 'Road 5, Banani']);
        $this->property->checkInGuide()->create([
            'check_in_time' => '15:00', 'check_out_time' => '10:30', 'wifi_name' => 'CottageNet', 'wifi_password' => 'river-88',
            'arrival_instructions' => "Blue gate & stairs\nFirst door", 'house_rules' => 'No smoking', 'departure_instructions' => 'Close the windows',
        ]);
    }

    public function test_each_reminder_is_due_only_inside_its_window(): void
    {
        $booking = $this->confirmedStay(); // Jan 15, 3:00 PM to Jan 18, 10:30 AM
        $service = app(StayReminderService::class);

        foreach ([
            '2027-01-14 14:59:59' => [],
            '2027-01-14 15:00:00' => ['check_in_reminder'],
            '2027-01-15 08:59:59' => ['check_in_reminder'],
            '2027-01-15 09:00:00' => ['check_in_reminder', 'house_guidebook'],
            '2027-01-15 15:00:00' => ['house_guidebook'],
            '2027-01-17 16:29:59' => ['house_guidebook'],
            '2027-01-17 16:30:00' => ['house_guidebook', 'departure_guidelines'],
            '2027-01-18 10:29:59' => ['house_guidebook', 'departure_guidelines'],
            '2027-01-18 10:30:00' => [],
        ] as $time => $expected) {
            $this->travelTo($time);
            $due = array_values(array_filter(array_keys(StayReminder::TYPES), fn (string $type): bool => $service->isDue($booking, $type)));
            $this->assertSame($expected, $due, $time);
        }
    }

    public function test_the_command_sends_each_reminder_at_its_time_and_only_once(): void
    {
        $booking = $this->confirmedStay();
        Notification::fake();

        $this->travelTo('2027-01-14 15:00:00');
        $this->artisan('roost:send-stay-reminders')->expectsOutputToContain('1 sent, 0 skipped')->assertSuccessful();
        $this->artisan('roost:send-stay-reminders')->expectsOutputToContain('0 sent, 1 skipped')->assertSuccessful();
        Notification::assertSentToTimes($this->guest, CheckInReminderNotification::class, 1);

        $this->travelTo('2027-01-15 09:00:00');
        $this->artisan('roost:send-stay-reminders')->expectsOutputToContain('1 sent, 1 skipped');
        Notification::assertSentToTimes($this->guest, HouseGuidebookNotification::class, 1);

        $this->travelTo('2027-01-17 16:30:00');
        $this->artisan('roost:send-stay-reminders')->expectsOutputToContain('1 sent, 1 skipped');
        Notification::assertSentToTimes($this->guest, DepartureGuidelinesNotification::class, 1);
        Notification::assertCount(3);
        Notification::assertNotSentTo($this->host, CheckInReminderNotification::class);

        $first = $booking->stayReminders()->where('reminder_type', 'check_in_reminder')->sole();
        $this->assertSame(['sent', '2027-01-14 15:00:00', '2027-01-14 15:00:00'], [$first->status, $first->scheduled_for->toDateTimeString(), $first->sent_at->toDateTimeString()]);
        $this->assertTrue($first->recipient->is($this->guest));
    }

    public function test_default_and_configured_times_are_used_without_a_guide(): void
    {
        $this->property->checkInGuide()->delete();
        $booking = $this->confirmedStay()->load('property');
        config(['booking.reminders.check_in_hours_before' => 48]);

        [$opens, $closes] = app(StayReminderService::class)->window($booking, 'check_in_reminder');

        $this->assertSame(['2027-01-13 14:00:00', '2027-01-15 14:00:00'], [$opens->toDateTimeString(), $closes->toDateTimeString()]);
        $this->travelTo($opens);
        $this->assertSame(1, app(StayReminderService::class)->dispatchDueReminders()['sent']);
    }

    public function test_departure_guidelines_wait_for_arrival_on_a_short_stay(): void
    {
        $this->property->checkInGuide->update(['check_in_time' => '20:00']);
        $booking = $this->confirmedStay(nights: 1);

        $this->assertSame('2027-01-15 20:00:00', app(StayReminderService::class)->window($booking, 'departure_guidelines')[0]->toDateTimeString());
    }

    public function test_only_confirmed_stays_get_reminders(): void
    {
        $booking = $this->confirmedStay();
        $this->travelTo('2027-01-15 12:00:00');
        Notification::fake();

        foreach (['pending', 'rejected', 'cancelled', 'completed'] as $status) {
            $booking->update(['status' => $status]);
            $this->assertSame(['sent' => 0, 'skipped' => 0, 'failed' => 0], app(StayReminderService::class)->dispatchDueReminders(), $status);
        }

        Notification::assertNothingSent();
        $this->assertDatabaseCount('stay_reminders', 0);
    }

    public function test_emails_contain_the_stay_details(): void
    {
        $booking = $this->confirmedStay();
        $this->travelTo('2027-01-15 12:00:00');
        app(StayReminderService::class)->dispatchDueReminders();
        $this->travelTo('2027-01-18 08:00:00');
        app(StayReminderService::class)->dispatchDueReminders();

        [$checkIn, $guidebook, $departure] = $this->sentEmails();
        $this->assertSame($this->guest->email, $checkIn->getTo()[0]->getAddress());

        foreach ([
            [$checkIn, ['Jan 15 – Jan 18, 2027', 'Road 5, Banani', 'Jan 15, 3:00 PM', $booking->accessCode->code, route('bookings.check-in', $booking)]],
            [$guidebook, ['CottageNet', 'river-88', "Blue gate & stairs\nFirst door", 'No smoking']],
            [$departure, ['Jan 18, 10:30 AM', 'Close the windows']],
        ] as [$email, $texts]) {
            foreach ($texts as $text) {
                $this->assertStringContainsString($text, $email->getTextBody());
            }
        }

        $this->assertStringContainsString('Blue gate &amp; stairs<br />', $guidebook->getHtmlBody());
    }

    public function test_a_revoked_or_missing_code_is_left_out_of_the_email_and_the_inbox(): void
    {
        $booking = $this->confirmedStay();
        $code = $booking->accessCode->code;
        app(AccessCodeService::class)->revokeCode($booking, $this->host);
        $this->travelTo('2027-01-14 16:00:00');
        app(StayReminderService::class)->dispatchDueReminders();

        $this->assertStringNotContainsString($code, $this->sentEmails()[0]->toString());
        $this->assertStringContainsString('Message your host', $this->sentEmails()[0]->getTextBody());
        $this->actingAs($this->guest)->get(route('notifications.index'))->assertOk()
            ->assertSee('Not available right now')->assertDontSee($code);
    }

    public function test_secrets_are_never_stored_in_the_notification_and_a_later_revocation_hides_the_code(): void
    {
        $booking = $this->confirmedStay();
        $code = $booking->accessCode->code;
        $this->travelTo('2027-01-15 12:00:00');
        app(StayReminderService::class)->dispatchDueReminders();

        $stored = DB::table('notifications')->pluck('data')->implode(' ');
        $this->assertStringNotContainsString($code, $stored);
        $this->assertStringNotContainsString('river-88', $stored);

        $this->actingAs($this->guest)->get(route('notifications.index'))->assertSee($code)->assertSee('river-88')
            ->assertHeader('Cache-Control', 'no-store, private');
        app(AccessCodeService::class)->revokeCode($booking, $this->host);
        $this->get(route('notifications.index'))->assertDontSee($code);

        $booking->update(['status' => 'cancelled']);
        $this->get(route('notifications.index'))->assertOk()->assertDontSee('river-88')->assertSee('This stay is cancelled');
    }

    public function test_a_failed_email_leaves_no_inbox_copy_and_is_tried_again(): void
    {
        $booking = $this->confirmedStay();
        $this->travelTo('2027-01-14 16:00:00');
        $mailIsDown = true;
        Event::listen(MessageSending::class, function () use (&$mailIsDown): void {
            if ($mailIsDown) {
                throw new RuntimeException('Mail server unavailable');
            }
        });

        $this->artisan('roost:send-stay-reminders')->expectsOutputToContain('1 failed')->assertFailed();
        $reminder = $booking->stayReminders()->sole();
        $this->assertSame(['failed', 'Mail server unavailable', null], [$reminder->status, $reminder->error_message, $reminder->sent_at]);
        $this->assertDatabaseCount('notifications', 0);
        $this->actingAs($this->host)->get(route('host.reservations.show', $booking))->assertSee('Trying again')->assertDontSee('Mail server unavailable');

        $mailIsDown = false;
        $this->artisan('roost:send-stay-reminders')->expectsOutputToContain('1 sent')->assertSuccessful();
        $this->assertSame(['sent', null], [$reminder->fresh()->status, $reminder->fresh()->error_message]);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseCount('stay_reminders', 1);
    }

    public function test_an_interrupted_delivery_is_not_repeated(): void
    {
        $booking = $this->confirmedStay();
        $this->travelTo('2027-01-14 16:00:00');
        $booking->stayReminders()->create(['recipient_id' => $this->guest->id, 'reminder_type' => 'check_in_reminder', 'scheduled_for' => now(), 'status' => 'failed']);

        $this->assertSame(['sent' => 0, 'skipped' => 1, 'failed' => 0], app(StayReminderService::class)->dispatchDueReminders());
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_inbox_filters_and_marks_notifications_as_read(): void
    {
        $this->confirmedStay();
        $this->travelTo('2027-01-15 12:00:00');
        app(StayReminderService::class)->dispatchDueReminders();
        $this->actingAs($this->guest);

        $this->get(route('dashboard'))->assertSee('<span class="nav-count">2<span class="sr-only"> unread</span></span>', false);
        $this->get(route('notifications.index'))->assertOk()
            ->assertSee('Check-in reminder')->assertSee('House guidebook')->assertSee('Test Cottage')
            ->assertSee('Jan 15 – Jan 18, 2027')->assertSee('CottageNet')->assertSee('Mark all as read');

        $first = $this->guest->notifications()->firstOrFail();
        $this->from(route('notifications.index'))->patch(route('notifications.read', $first))->assertRedirect(route('notifications.index'));
        $this->assertNotNull($first->fresh()->read_at);
        $this->get(route('notifications.index', ['filter' => 'unread']))->assertViewHas('notifications', fn ($page) => $page->total() === 1);
        $this->get(route('notifications.index'))->assertViewHas('notifications', fn ($page) => $page->total() === 2);

        $this->patch(route('notifications.read-all'))->assertRedirect(route('notifications.index'));
        $this->assertSame(0, $this->guest->unreadNotifications()->count());
        $this->get(route('notifications.index', ['filter' => 'unread']))->assertSee('You are all caught up')->assertDontSee('class="nav-count"', false);
        $this->get(route('notifications.index', ['filter' => 'other']))->assertSessionHasErrors('filter');
    }

    public function test_users_can_only_see_and_mark_their_own_notifications(): void
    {
        $this->confirmedStay();
        $this->travelTo('2027-01-14 16:00:00');
        app(StayReminderService::class)->dispatchDueReminders();
        $notification = DatabaseNotification::query()->sole();

        foreach ([$this->user('guest', 'Other'), $this->host] as $stranger) {
            $this->actingAs($stranger)->get(route('notifications.index'))->assertOk()->assertDontSee('Test Cottage');
            $this->patch(route('notifications.read', $notification))->assertForbidden();
            $this->patch(route('notifications.read-all'))->assertRedirect();
        }

        $this->assertNull($notification->fresh()->read_at);
        $this->post(route('logout'));
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
        $this->patch(route('notifications.read', $notification))->assertRedirect(route('login'));
    }

    public function test_host_sees_the_delivery_status_of_each_reminder(): void
    {
        $booking = $this->confirmedStay();
        $this->travelTo('2027-01-14 16:00:00');
        app(StayReminderService::class)->dispatchDueReminders();
        $states = fn (): array => array_column(app(StayReminderService::class)->statusFor($booking->fresh()), 'state');

        $this->assertSame(['sent', 'upcoming', 'upcoming'], $states());
        $this->actingAs($this->host)->get(route('host.reservations.show', $booking))->assertOk()
            ->assertSeeInOrder(['Automated stay reminders', 'Check-in reminder', 'Sent', 'Jan 14, 4:00 PM', 'House guidebook', 'Upcoming', 'Jan 15, 9:00 AM', 'Departure guidelines', 'Jan 17, 4:30 PM']);

        $this->travelTo('2027-01-15 10:00:00');
        $this->assertSame(['sent', 'due', 'upcoming'], $states());
        $this->travelTo('2027-01-18 12:00:00');
        $this->assertSame(['sent', 'missed', 'missed'], $states());

        $booking->update(['status' => 'cancelled']);
        $this->get(route('host.reservations.show', $booking))->assertDontSee('Automated stay reminders');
    }

    public function test_the_command_is_scheduled_every_fifteen_minutes(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains($event->command ?? '', 'roost:send-stay-reminders'));

        $this->assertSame('*/15 * * * *', $event?->expression);
        $this->assertTrue($event->withoutOverlapping);
    }

    public function test_demo_seeder_makes_all_three_types_due_at_any_hour_and_is_repeatable(): void
    {
        foreach (['00:05', '08:59', '09:00', '12:00', '16:59', '17:00', '23:55'] as $day => $time) {
            $this->travelTo("2027-02-0".($day + 1)." $time:00");
            $this->seed(StayReminderDemoSeeder::class);
            $bookings = Booking::query()->count();
            app(StayReminderService::class)->dispatchDueReminders();

            $sent = StayReminder::query()->where('status', 'sent')->whereDate('sent_at', today())->distinct()->pluck('reminder_type');
            $this->assertEqualsCanonicalizing(array_keys(StayReminder::TYPES), $sent->all(), $time);

            $this->seed(StayReminderDemoSeeder::class);
            $this->assertSame(0, app(StayReminderService::class)->dispatchDueReminders()['sent'], $time);
            $this->assertSame($bookings, Booking::query()->count());
        }
    }

    private function confirmedStay(int $nights = 3): Booking
    {
        $this->book($this->guest, $this->property->refresh(), $this->stay(5, ['check_out' => today()->addDays(5 + $nights)->toDateString()]))
            ->assertSessionHasNoErrors();

        return Booking::query()->latest('id')->firstOrFail();
    }

    /** @return array<int, \Symfony\Component\Mime\Email> */
    private function sentEmails(): array
    {
        return Mail::mailer('array')->getSymfonyTransport()->messages()->map(fn ($message) => $message->getOriginalMessage())->all();
    }
}
