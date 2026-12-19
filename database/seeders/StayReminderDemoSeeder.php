<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Property;
use App\Models\StayReminder;
use App\Models\User;
use App\Services\AccessCodeService;
use App\Services\CheckInGuideService;
use App\Services\StayReminderService;
use App\Services\TurnoverService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * F19 demo: one guest leaving a place and arriving at another, timed so that all three
 * reminders are due at any hour. Running it again changes nothing while they are due;
 * after that it moves the same two stays to the present, ready to be shown again.
 */
class StayReminderDemoSeeder extends Seeder
{
    /** These creation times identify the two demo stays. */
    private const LEAVING = '2026-04-01 09:00:00';
    private const ARRIVING = '2026-04-02 09:00:00';

    public function run(
        StayReminderService $reminders,
        CheckInGuideService $guides,
        AccessCodeService $accessCodes,
        TurnoverService $turnovers,
    ): void {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Reminder demo data is only available in local and testing environments.');
        }

        if (User::query()->where('email', 'f4.guest1@example.test')->doesntExist()) {
            $this->call(BookingDemoSeeder::class);
        }

        DB::transaction(function () use ($reminders, $guides, $accessCodes, $turnovers): void {
            $cabin = $this->place('Surma Hillside Cabin', 'Zindabazar, Sylhet', 5600);
            $flat = $this->place('Karnaphuli Harbour Flat', 'Agrabad, Chattogram', 4800);
            $leaving = $cabin->bookings()->where('created_at', self::LEAVING)->first();
            $arriving = $flat->bookings()->where('created_at', self::ARRIVING)->first();

            if ($leaving && $arriving
                && $reminders->isDue($leaving, StayReminder::TYPE_DEPARTURE)
                && $reminders->isDue($arriving, StayReminder::TYPE_CHECK_IN)) {
                return;
            }

            // An 11 AM check-out has no departure reminder due around midday, so use evening times then.
            [$checkOut, $checkIn] = now()->hour >= 9 && now()->hour < 17 ? ['18:00', '19:00'] : ['11:00', '14:00'];
            $day = now()->format('H:i') < $checkOut ? today() : today()->addDay();

            $leaving = $this->stay($cabin, self::LEAVING, $day->copy()->subDays(2), $day);
            $arriving = $this->stay($flat, self::ARRIVING, $day, $day->copy()->addDays(2));

            $guides->save($cabin, $this->guide($checkIn, $checkOut, 'SurmaCabin', 'tea-garden-26', 'Take the stone steps beside the tea stall. The cabin has a red door.'));
            $guides->save($flat, $this->guide($checkIn, $checkOut, 'HarbourFlat', 'boat-lights-14', 'Use the side entrance and take the lift to the fourth floor. The flat is on the right.'));

            foreach ([$leaving, $arriving] as $booking) {
                $accessCodes->provisionForBooking($booking);
                $turnovers->scheduleForBooking($booking);
            }
        });
    }

    private function place(string $title, string $location, int $rate): Property
    {
        $host = User::query()->where('email', 'f4.host1@example.test')->sole();

        return $host->properties()->firstOrCreate(['title' => $title], [
            'description' => 'A demo place for stay reminders.', 'location' => $location, 'nightly_rate' => $rate,
            'guest_capacity' => 3, 'status' => 'published', 'instant_book' => true,
        ]);
    }

    private function stay(Property $property, string $bookedAt, $checkIn, $checkOut): Booking
    {
        $booking = $property->bookings()->where('created_at', $bookedAt)->firstOrNew();
        $booking->forceFill([
            'guest_id' => User::query()->where('email', 'f4.guest1@example.test')->sole()->id,
            'check_in' => $checkIn, 'check_out' => $checkOut, 'guest_count' => 2,
            'subtotal' => $property->nightly_rate * 2, 'total_amount' => $property->nightly_rate * 2,
            'status' => Booking::STATUS_CONFIRMED, 'confirmed_at' => $bookedAt, 'created_at' => $bookedAt,
        ])->save();

        // The stay was moved to new dates, so its reminders have to go out again.
        $booking->stayReminders()->delete();

        return $booking;
    }

    private function guide(string $checkIn, string $checkOut, string $wifi, string $password, string $arrival): array
    {
        return [
            'check_in_time' => $checkIn,
            'check_out_time' => $checkOut,
            'wifi_name' => $wifi,
            'wifi_password' => $password,
            'arrival_instructions' => "$arrival\nType your code on the keypad and press the tick button.",
            'house_rules' => "No smoking indoors.\nQuiet hours are 10 PM to 7 AM.",
            'departure_instructions' => "Wash any dishes you used.\nTurn off the lights and air conditioning.\nPull the door shut until it clicks.",
        ];
    }
}
