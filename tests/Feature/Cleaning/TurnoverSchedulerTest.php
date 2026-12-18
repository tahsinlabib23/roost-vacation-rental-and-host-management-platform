<?php

namespace Tests\Feature\Cleaning;

use App\Models\Booking;
use App\Models\Cleaner;
use App\Models\CleaningTask;
use App\Models\Property;
use App\Models\User;
use App\Services\CheckInGuideService;
use App\Services\TurnoverService;
use Database\Seeders\TurnoverDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Bookings\BuildsBookingFixtures;
use Tests\TestCase;

class TurnoverSchedulerTest extends TestCase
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

    public function test_instant_book_schedules_a_cleaning_on_the_check_out_date(): void
    {
        $task = $this->confirmedStay(5)->cleaningTask;

        $this->assertSame('2027-01-18', $task->scheduled_date->toDateString());
        $this->assertWindow('2027-01-18 11:00', '2027-01-18 18:00', $task);
        $this->assertSame('scheduled', $task->status);
        $this->assertFalse($task->is_same_day_turnover);
        $this->assertNull($task->cleaner_id);
        $this->assertTrue($task->property->is($this->property));
    }

    public function test_host_approval_schedules_a_cleaning_with_the_guide_times(): void
    {
        $this->property->update(['instant_book' => false]);
        $this->property->checkInGuide()->create(['check_in_time' => '15:00', 'check_out_time' => '10:30']);
        $booking = $this->confirmedStay(5);
        $this->assertSame('pending', $booking->status);
        $this->assertDatabaseCount('cleaning_tasks', 0);

        $this->actingAs($this->host)->patch(route('host.reservations.approve', $booking))->assertSessionHasNoErrors();

        $this->assertWindow('2027-01-18 10:30', '2027-01-18 18:00', $booking->cleaningTask()->sole());
    }

    public function test_scheduling_again_keeps_one_task_and_needs_a_confirmed_stay(): void
    {
        $booking = $this->confirmedStay(5);
        $first = $booking->cleaningTask;
        $first->update(['notes' => 'Bring linen', 'status' => 'completed']);

        $again = app(TurnoverService::class)->scheduleForBooking($booking);

        $this->assertTrue($again->is($first));
        $this->assertSame(['completed', 'Bring linen'], [$again->status, $again->notes]);
        $this->assertDatabaseCount('cleaning_tasks', 1);

        $pending = $this->property($this->host, ['title' => 'Other'])->bookings()->create([
            ...$this->stay(), 'guest_id' => $this->guest->id, 'status' => 'pending', 'subtotal' => 1, 'total_amount' => 1,
        ]);
        $this->expectException(ValidationException::class);
        app(TurnoverService::class)->scheduleForBooking($pending);
    }

    public function test_same_day_turnover_is_detected_when_the_later_stay_is_confirmed_last(): void
    {
        $leaving = $this->confirmedStay(5);
        $arriving = $this->confirmedStay(8);

        $this->assertTurnover($leaving, $arriving);
        $this->assertFalse($arriving->cleaningTask->is_same_day_turnover);
    }

    public function test_same_day_turnover_is_detected_when_the_earlier_stay_is_confirmed_last(): void
    {
        $arriving = $this->confirmedStay(8);
        $leaving = $this->confirmedStay(5);

        $this->assertTurnover($leaving, $arriving);
        $this->assertFalse($arriving->fresh()->cleaningTask->is_same_day_turnover);
    }

    public function test_host_approval_also_tightens_the_cleaning_before_it(): void
    {
        $leaving = $this->confirmedStay(5);
        $this->property->update(['instant_book' => false]);
        $arriving = $this->confirmedStay(8);
        $this->assertFalse($leaving->cleaningTask->is_same_day_turnover);

        $this->actingAs($this->host)->patch(route('host.reservations.approve', $arriving))->assertSessionHasNoErrors();

        $this->assertTurnover($leaving, $arriving);
    }

    public function test_other_places_gaps_and_unconfirmed_stays_are_not_turnovers(): void
    {
        $leaving = $this->confirmedStay(5);
        $this->confirmedStay(9);
        $this->confirmedStay(8, $this->property($this->host, ['title' => 'Elsewhere', 'instant_book' => true]));
        $cancelled = $this->property->bookings()->create([
            ...$this->stay(8), 'guest_id' => $this->guest->id, 'status' => 'cancelled', 'subtotal' => 1, 'total_amount' => 1,
        ]);
        app(TurnoverService::class)->scheduleForBooking($leaving);

        $this->assertFalse($leaving->fresh()->cleaningTask->is_same_day_turnover);
        $this->assertNull($cancelled->cleaningTask);
    }

    public function test_a_stay_already_marked_completed_still_gets_its_turnover_flag(): void
    {
        $leaving = $this->confirmedStay(0);
        $this->travelTo('2027-01-13 11:30:00');
        $this->actingAs($this->host)->patch(route('host.reservations.complete', $leaving))->assertSessionHasNoErrors();

        $arriving = $this->confirmedStay(0);

        $this->assertTurnover($leaving, $arriving);
    }

    public function test_guide_times_update_only_future_scheduled_cleanings(): void
    {
        $past = $this->confirmedStay(0);
        $leaving = $this->confirmedStay(5);
        $this->confirmedStay(8);
        $started = $this->confirmedStay(20);
        $started->cleaningTask->update(['status' => 'in_progress']);
        $this->travelTo('2027-01-14 09:00:00');

        $this->actingAs($this->host)->put(route('properties.check-in-guide.update', $this->property), [
            'check_in_time' => '16:00', 'check_out_time' => '10:00',
        ])->assertSessionHasNoErrors();

        $this->assertWindow('2027-01-18 10:00', '2027-01-18 16:00', $leaving->fresh()->cleaningTask);
        $this->assertWindow('2027-01-13 11:00', '2027-01-13 18:00', $past->fresh()->cleaningTask);
        $this->assertWindow('2027-02-02 11:00', '2027-02-02 18:00', $started->fresh()->cleaningTask);
    }

    public function test_custom_times_survive_a_guide_change_while_they_still_fit(): void
    {
        $leaving = $this->confirmedStay(5);
        $this->updateTask($leaving, ['window_start' => '12:00', 'window_end' => '13:30'])->assertSessionHasNoErrors();
        $guides = app(CheckInGuideService::class);

        $guides->save($this->property, ['check_in_time' => '15:00', 'check_out_time' => '10:00']);
        $this->assertWindow('2027-01-18 12:00', '2027-01-18 13:30', $leaving->fresh()->cleaningTask);

        // The next guest arrives before the custom end time, so the automatic window returns.
        $guides->save($this->property, ['check_in_time' => '13:00', 'check_out_time' => '10:00']);
        $this->confirmedStay(8);
        $this->assertWindow('2027-01-18 10:00', '2027-01-18 13:00', $leaving->fresh()->cleaningTask);
        $this->assertFalse($leaving->fresh()->cleaningTask->has_custom_window);
    }

    public function test_window_limits_and_reset(): void
    {
        $leaving = $this->confirmedStay(5);
        $this->confirmedStay(8);

        $this->updateTask($leaving, ['window_start' => '09:00', 'window_end' => '12:00'])->assertSessionHasErrors('window_start');
        $this->updateTask($leaving, ['window_start' => '12:00', 'window_end' => '15:00'])->assertSessionHasErrors('window_end');
        $this->updateTask($leaving, ['window_start' => '13:00', 'window_end' => '12:00'])->assertSessionHasErrors('window_end');
        $this->updateTask($leaving, ['window_start' => '13:00', 'window_end' => ''])->assertSessionHasErrors('window_end');
        $this->assertWindow('2027-01-18 11:00', '2027-01-18 14:00', $leaving->fresh()->cleaningTask);

        $this->updateTask($leaving, ['window_start' => '12:00', 'window_end' => '13:00'])->assertSessionHasNoErrors();
        $this->assertTrue($leaving->fresh()->cleaningTask->has_custom_window);
        $this->updateTask($leaving, ['window_start' => '', 'window_end' => ''])->assertSessionHasNoErrors();
        $this->assertWindow('2027-01-18 11:00', '2027-01-18 14:00', $leaving->fresh()->cleaningTask);
    }

    public function test_notes_can_be_saved_when_there_is_no_time_between_stays(): void
    {
        app(CheckInGuideService::class)->save($this->property, ['check_in_time' => '12:00', 'check_out_time' => '12:00']);
        $leaving = $this->confirmedStay(5);
        $this->confirmedStay(8);

        $this->updateTask($leaving, ['window_start' => '12:00', 'window_end' => '12:00', 'notes' => 'Ask for help'])->assertSessionHasNoErrors();

        $this->assertSame('Ask for help', $leaving->fresh()->cleaningTask->notes);
        $this->actingAs($this->host)->get(route('host.cleaning.index'))->assertOk()->assertSee('There is no time to clean');
    }

    public function test_cancelling_a_stay_cancels_its_cleaning_and_frees_the_one_before(): void
    {
        $leaving = $this->confirmedStay(5);
        $arriving = $this->confirmedStay(8);

        // The booking is still confirmed here: F13 may call this before or after changing it.
        app(TurnoverService::class)->cancelForBooking($arriving);

        $before = $leaving->fresh()->cleaningTask;
        $this->assertSame('cancelled', $arriving->fresh()->cleaningTask->status);
        $this->assertSame('scheduled', $before->status);
        $this->assertFalse($before->is_same_day_turnover);
        $this->assertNull($before->next_booking_id);
        $this->assertWindow('2027-01-18 11:00', '2027-01-18 18:00', $before);
    }

    public function test_crew_contacts_can_be_added_edited_deactivated_and_deleted(): void
    {
        $this->actingAs($this->host)->post(route('host.cleaners.store'), ['name' => '', 'phone' => 'call me', 'email' => 'nope'])
            ->assertSessionHasErrors(['name', 'phone', 'email']);
        $this->post(route('host.cleaners.store'), ['name' => 'Rokeya', 'phone' => '+880 1700-000001', 'host_id' => $this->guest->id])
            ->assertRedirect(route('host.cleaners.index'))->assertSessionHasNoErrors();

        $cleaner = Cleaner::query()->sole();
        $this->assertTrue($cleaner->host->is($this->host));
        $this->assertTrue($cleaner->is_active);

        $this->get(route('host.cleaners.edit', $cleaner))->assertOk()->assertSee('Rokeya');
        $this->patch(route('host.cleaners.update', $cleaner), ['name' => 'Rokeya B', 'phone' => '01700000002', 'notes' => 'Fridays off'])->assertSessionHasNoErrors();
        $this->patch(route('host.cleaners.update', $cleaner), ['is_active' => 0])->assertSessionHasNoErrors();
        $cleaner->refresh();
        $this->assertSame(['Rokeya B', '01700000002', 'Fridays off', false], [$cleaner->name, $cleaner->phone, $cleaner->notes, $cleaner->is_active]);
        $this->get(route('host.cleaners.index'))->assertOk()->assertSee('Inactive');

        $task = $this->confirmedStay(5)->cleaningTask;
        $task->update(['cleaner_id' => $cleaner->id]);
        $this->actingAs($this->host)->delete(route('host.cleaners.destroy', $cleaner))->assertRedirect(route('host.cleaners.index'));
        $this->assertModelMissing($cleaner);
        $this->assertNull($task->fresh()->cleaner_id);
    }

    public function test_only_active_cleaners_from_the_hosts_own_crew_can_be_assigned(): void
    {
        $booking = $this->confirmedStay(5);
        $mine = $this->cleaner($this->host);
        $theirs = $this->cleaner($this->user('host', 'Other'));

        $this->updateTask($booking, ['cleaner_id' => $theirs->id])->assertSessionHasErrors('cleaner_id');
        $this->updateTask($booking, ['cleaner_id' => $mine->id])->assertSessionHasNoErrors();
        $this->assertTrue($booking->fresh()->cleaningTask->cleaner->is($mine));

        $mine->update(['is_active' => false]);
        $this->updateTask($booking, ['cleaner_id' => $mine->id])->assertSessionHasNoErrors();
        $this->updateTask($booking, ['cleaner_id' => ''])->assertSessionHasNoErrors();
        $this->assertNull($booking->fresh()->cleaningTask->cleaner_id);
        $this->updateTask($booking, ['cleaner_id' => $mine->id])->assertSessionHasErrors('cleaner_id');
    }

    public function test_status_moves_one_step_at_a_time_from_the_check_out_date(): void
    {
        $booking = $this->confirmedStay(0);
        $this->updateTask($booking, ['status' => 'in_progress'])->assertSessionHasErrors('cleaning');

        $this->travelTo('2027-01-13 11:15:00');
        $this->updateTask($booking, ['status' => 'completed'])->assertSessionHasErrors('cleaning');
        $this->updateTask($booking, ['status' => 'cancelled'])->assertSessionHasErrors('status');
        $this->updateTask($booking, ['status' => 'in_progress'])->assertSessionHasNoErrors();
        $this->assertSame('2027-01-13 11:15:00', $booking->fresh()->cleaningTask->started_at->toDateTimeString());

        $this->travelTo('2027-01-13 13:00:00');
        $this->updateTask($booking, ['status' => 'completed'])->assertSessionHasNoErrors();
        $task = $booking->fresh()->cleaningTask;
        $this->assertSame('completed', $task->status);
        $this->assertSame('2027-01-13 13:00:00', $task->completed_at->toDateTimeString());

        $this->updateTask($booking, ['status' => 'in_progress'])->assertSessionHasErrors('cleaning');
        $this->updateTask($booking, ['window_start' => '12:00', 'window_end' => '13:00'])->assertSessionHasErrors('window_start');
        $this->updateTask($booking, ['notes' => 'Lamp broken'])->assertSessionHasNoErrors();
    }

    public function test_schedule_shows_stats_filters_and_the_turnover_alert(): void
    {
        $leaving = $this->confirmedStay(5);
        $this->confirmedStay(8);
        $cleaner = $this->cleaner($this->host);
        $leaving->cleaningTask->update(['cleaner_id' => $cleaner->id]);
        $this->confirmedStay(5, $this->property($this->user('host', 'Other'), ['title' => 'Not mine', 'instant_book' => true]));
        $this->actingAs($this->host);

        $this->get(route('host.cleaning.index'))->assertOk()
            ->assertViewHas('stats', ['upcoming' => 2, 'same_day' => 1, 'unassigned' => 1, 'completed' => 0])
            ->assertSee('11:00 AM – 2:00 PM')->assertSee('arrives from 2:00 PM')->assertDontSee('Not mine');

        foreach ([
            [['cleaner' => 'unassigned'], 1], [['cleaner' => $cleaner->id], 1], [['status' => 'completed'], 0],
            [['property' => $this->property->id, 'status' => 'scheduled'], 2], [['booking' => $leaving->id], 1],
        ] as [$query, $count]) {
            $this->get(route('host.cleaning.index', $query))->assertOk()->assertViewHas('tasks', fn ($tasks) => $tasks->total() === $count);
        }
    }

    public function test_reservation_page_shows_the_turnover_card(): void
    {
        $leaving = $this->confirmedStay(5);
        $this->confirmedStay(8);

        $this->actingAs($this->host)->get(route('host.reservations.show', $leaving))->assertOk()
            ->assertSee('Turnover &amp; cleaning', false)->assertSee('11:00 AM – 2:00 PM')->assertSee('Not assigned')
            ->assertSee(route('host.cleaning.index', ['booking' => $leaving->id]));

        $leaving->update(['status' => 'cancelled']);
        $this->get(route('host.reservations.show', $leaving))->assertOk()->assertDontSee('Turnover &amp; cleaning', false);
    }

    public function test_only_the_owning_host_can_see_or_change_cleanings_and_crew(): void
    {
        $task = $this->confirmedStay(5)->cleaningTask;
        $cleaner = $this->cleaner($this->host);
        $this->post(route('logout'));
        $this->get(route('host.cleaning.index'))->assertRedirect(route('login'));

        foreach ([$this->user('host', 'Other'), $this->guest] as $stranger) {
            $this->actingAs($stranger);
            $this->patch(route('host.cleaning.update', $task), ['notes' => 'x'])->assertForbidden();
            $this->get(route('host.cleaners.edit', $cleaner))->assertForbidden();
            $this->patch(route('host.cleaners.update', $cleaner), ['name' => 'x'])->assertForbidden();
            $this->delete(route('host.cleaners.destroy', $cleaner))->assertForbidden();
        }

        $this->get(route('host.cleaning.index'))->assertForbidden();
        $this->get(route('host.cleaners.index'))->assertForbidden();
        $this->post(route('host.cleaners.store'), ['name' => 'x', 'phone' => '0170000000'])->assertForbidden();
        $this->assertNull($task->fresh()->notes);
    }

    public function test_demo_seeder_is_repeatable_and_shows_a_same_day_turnover(): void
    {
        $this->seed(TurnoverDemoSeeder::class);
        $counts = fn (): array => [Booking::query()->count(), CleaningTask::query()->count(), Cleaner::query()->count()];
        $first = $counts();
        $this->seed(TurnoverDemoSeeder::class);

        $this->assertSame($first, $counts());
        $this->assertTrue(CleaningTask::query()->open()->where('is_same_day_turnover', true)
            ->whereDate('scheduled_date', '>', today())->whereRelation('property', 'title', 'Jamuna Riverside House')->exists());
        $this->assertFalse(Booking::query()->where('status', 'confirmed')->whereDoesntHave('cleaningTask')->exists());
    }

    private function confirmedStay(int $startsIn, ?Property $property = null): Booking
    {
        $this->book($this->guest, $property ?? $this->property->refresh(), $this->stay($startsIn))->assertSessionHasNoErrors();

        return Booking::query()->latest('id')->firstOrFail();
    }

    private function cleaner(User $host): Cleaner
    {
        return $host->cleaners()->create(['name' => 'Cleaner', 'phone' => '+880 1700-000001']);
    }

    private function updateTask(Booking $booking, array $data)
    {
        return $this->actingAs($this->host)->from(route('host.cleaning.index'))
            ->patch(route('host.cleaning.update', $booking->cleaningTask), $data)
            ->assertRedirect(route('host.cleaning.index'));
    }

    private function assertTurnover(Booking $leaving, Booking $arriving): void
    {
        $task = $leaving->fresh()->cleaningTask;
        $this->assertTrue($task->is_same_day_turnover);
        $this->assertTrue($task->nextBooking->is($arriving));
        $day = $leaving->check_out->toDateString();
        $this->assertWindow("$day 11:00", "$day 14:00", $task);
    }

    private function assertWindow(string $start, string $end, CleaningTask $task): void
    {
        $this->assertSame([$start, $end], [$task->window_start->format('Y-m-d H:i'), $task->window_end->format('Y-m-d H:i')]);
    }
}
