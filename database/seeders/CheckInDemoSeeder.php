<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Property;
use App\Models\User;
use App\Services\AccessCodeService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * F8 demo: check-in guides, and access codes for confirmed demo stays.
 * Safe to rerun: guides you edited and codes you revoked are left alone.
 */
class CheckInDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Check-in demo data is only available in local and testing environments.');
        }

        if (User::query()->where('email', 'f5.guest1@example.test')->doesntExist()) {
            $this->call(ReservationDemoSeeder::class);
        }

        DB::transaction(function (): void {
            $host = User::query()->where('email', 'f4.host1@example.test')->sole();
            $studio = $host->properties()->where('title', 'Shapla Garden Studio')->sole();

            $this->guide($studio, '14:00', '11:00', 'ShaplaStudio', 'courtyard-2026',
                "Enter through the green gate beside the bakery.\nTake the stairs to the second floor. The studio is the door on the left.\nType your code on the keypad and press the tick button.");
            $this->guide($host->properties()->where('title', 'Jamuna Riverside House')->sole(), '15:00', '10:30', 'JamunaHouse', 'river-breeze-88',
                "Follow the river road past the school. The house has a blue roof.\nPark inside the gate on the right.\nType your code on the front door keypad, then turn the handle up.");

            // Only exists when the F10 demo data has been seeded.
            $villa = Property::query()->where('title', 'Lakeview Villa')
                ->whereHas('host', fn ($query) => $query->where('email', 'f10.host1@example.test'))->first();

            if ($villa) {
                $this->guide($villa, '14:00', '11:00', 'LakeviewGuest', 'gulshan-lake',
                    "Tell the guard at the main gate that you are staying in the villa.\nType your code on the keypad beside the front door.");
            }

            $this->currentStay($studio);

            Booking::query()->where('status', Booking::STATUS_CONFIRMED)
                ->whereDoesntHave('accessCodes')
                ->whereHas('property.host', fn ($query) => $query->where('email', 'like', '%@example.test'))
                ->get()
                ->each(fn (Booking $booking) => app(AccessCodeService::class)->provisionForBooking($booking));
        });
    }

    private function guide(Property $property, string $checkIn, string $checkOut, string $wifi, string $password, string $arrival): void
    {
        $property->checkInGuide()->firstOrCreate([], [
            'check_in_time' => $checkIn,
            'check_out_time' => $checkOut,
            'wifi_name' => $wifi,
            'wifi_password' => $password,
            'arrival_instructions' => $arrival,
            'house_rules' => "No smoking indoors.\nQuiet hours are 10 PM to 7 AM.\nPlease do not bring extra overnight guests.",
            'departure_instructions' => "Wash any dishes you used.\nTurn off the lights, fans and air conditioning.\nClose the windows and pull the door shut until it clicks.",
        ]);
    }

    /** A guest who is staying right now, so one code shows as Active. */
    private function currentStay(Property $property): void
    {
        $guest = User::query()->where('email', 'f4.guest1@example.test')->sole();
        $checkIn = today()->subDay()->toDateString();
        $checkOut = today()->addDays(2)->toDateString();
        $requestedAt = '2026-02-06 09:00:00';

        $exists = Booking::query()->where('property_id', $property->id)->where('created_at', $requestedAt)->exists();
        $datesTaken = $property->bookings()->holdingDates()
            ->where('check_in', '<', $checkOut)->where('check_out', '>', $checkIn)->exists();

        if ($exists || $datesTaken) {
            return;
        }

        $property->bookings()->create([
            'guest_id' => $guest->id, 'check_in' => $checkIn, 'check_out' => $checkOut, 'guest_count' => 2,
            'subtotal' => $property->nightly_rate * 3, 'total_amount' => $property->nightly_rate * 3,
            'status' => Booking::STATUS_CONFIRMED, 'confirmed_at' => $requestedAt, 'created_at' => $requestedAt,
        ]);
    }
}
