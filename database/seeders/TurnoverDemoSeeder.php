<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\CleaningTask;
use App\Models\Property;
use App\Models\User;
use App\Services\AccessCodeService;
use App\Services\TurnoverService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * F9 demo: a cleaning crew, cleanings for confirmed demo stays, and two stays that
 * meet on the same day. Safe to rerun: your own changes to them are left alone.
 */
class TurnoverDemoSeeder extends Seeder
{
    public function run(TurnoverService $turnovers, AccessCodeService $accessCodes): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Turnover demo data is only available in local and testing environments.');
        }

        if (Property::query()->where('title', 'Jamuna Riverside House')->whereHas('checkInGuide')->doesntExist()) {
            $this->call(CheckInDemoSeeder::class);
        }

        DB::transaction(function () use ($turnovers, $accessCodes): void {
            $host = User::query()->where('email', 'f4.host1@example.test')->sole();
            $house = $host->properties()->where('title', 'Jamuna Riverside House')->sole();
            $firstRun = $host->cleaners()->doesntExist();

            if ($firstRun) {
                $this->crew($host);
            }

            foreach ($this->backToBackStays($house) as $booking) {
                $accessCodes->provisionForBooking($booking);
            }

            Booking::query()->where('status', Booking::STATUS_CONFIRMED)
                ->whereDoesntHave('cleaningTask')
                ->whereHas('property.host', fn ($query) => $query->where('email', 'like', '%@example.test'))
                ->orderBy('check_in')->get()
                ->each(fn (Booking $booking) => $turnovers->scheduleForBooking($booking));

            if ($firstRun) {
                $this->finishedCleaning($house);
                // One assigned example; the others stay open for you to assign.
                CleaningTask::query()->open()
                    ->whereHas('property', fn ($query) => $query->where('host_id', $host->id)->where('title', 'Shapla Garden Studio'))
                    ->whereDate('scheduled_date', '>=', today())->orderBy('scheduled_date')->first()
                    ?->update(['cleaner_id' => $host->cleaners()->where('name', 'Rokeya Begum')->value('id')]);
            }
        });
    }

    private function crew(User $host): void
    {
        $host->cleaners()->createMany([
            ['name' => 'Rokeya Begum', 'phone' => '+880 1700-000001', 'email' => 'rokeya.cleaner@example.test', 'notes' => 'Works Saturday to Thursday. Brings her own supplies.'],
            ['name' => 'Jamal Hossain', 'phone' => '+880 1700-000002', 'notes' => 'Good for same-day turnovers. Needs a day of notice.'],
            ['name' => 'Shilpi Akter', 'phone' => '+880 1700-000003', 'email' => 'shilpi.cleaner@example.test', 'notes' => 'Away until spring.', 'is_active' => false],
        ]);
    }

    /**
     * Two confirmed stays where one guest leaves on the day the next arrives.
     * The fixed creation times identify them when the seeder runs again.
     *
     * @return array<int, Booking>
     */
    private function backToBackStays(Property $property): array
    {
        $requestedAt = ['2026-03-01 09:00:00', '2026-03-02 09:00:00'];

        if ($property->bookings()->whereIn('created_at', $requestedAt)->exists()) {
            return [];
        }

        for ($start = 2; $start < 120; $start++) {
            $days = array_map(fn (int $offset): string => today()->addDays($start + $offset)->toDateString(), [0, 3, 6]);
            $taken = $property->bookings()->holdingDates()
                ->where('check_in', '<', $days[2])->where('check_out', '>', $days[0])->exists()
                || $property->calendarDays()->where('is_available', false)
                    ->where('calendar_date', '>=', $days[0])->where('calendar_date', '<', $days[2])->exists();

            if ($taken) {
                continue;
            }

            return array_map(fn (int $index, string $email): Booking => $property->bookings()->create([
                'guest_id' => User::query()->where('email', $email)->sole()->id,
                'check_in' => $days[$index], 'check_out' => $days[$index + 1], 'guest_count' => 2 + $index,
                'subtotal' => $property->nightly_rate * 3, 'total_amount' => $property->nightly_rate * 3,
                'status' => Booking::STATUS_CONFIRMED, 'created_at' => $requestedAt[$index],
                'confirmed_at' => $requestedAt[$index], 'decided_at' => $requestedAt[$index],
            ]), [0, 1], ['f5.guest2@example.test', 'f5.guest1@example.test']);
        }

        return [];
    }

    private function finishedCleaning(Property $property): void
    {
        $booking = $property->bookings()->where('status', Booking::STATUS_COMPLETED)
            ->whereDoesntHave('cleaningTask')->latest('check_out')->first();
        $start = $booking ? $property->checkOutAt($booking->check_out) : null;

        $booking?->cleaningTask()->create([
            'property_id' => $property->id,
            'cleaner_id' => $property->host->cleaners()->where('name', 'Jamal Hossain')->value('id'),
            'scheduled_date' => $booking->check_out,
            'window_start' => $start, 'window_end' => $start->setTime(18, 0),
            'status' => CleaningTask::STATUS_COMPLETED,
            'started_at' => $start->addMinutes(20), 'completed_at' => $start->addMinutes(170),
            'notes' => 'Replaced the bathroom towels. One spare light bulb left in the kitchen drawer.',
        ]);
    }
}
