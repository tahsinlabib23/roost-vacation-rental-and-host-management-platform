<?php

namespace Database\Seeders;

use App\Models\Promotion;
use App\Models\Property;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BookingDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Booking demo data is only available in local and testing environments.');
        }

        DB::transaction(function (): void {
            $host = $this->user('f4.host1@example.test', 'Tania Sultana', 'host');
            $this->user('f4.guest1@example.test', 'Rafi Ahmed', 'guest');
            $otherGuest = $this->user('f4.guest2@example.test', 'Mitu Akter', 'guest');

            $instant = $this->property($host, 'Shapla Garden Studio', 'Dhanmondi, Dhaka', 4500, true);
            $request = $this->property($host, 'Jamuna Riverside House', 'Sirajganj', 6000, false);
            $this->coupon($instant, 'INSTANT10');
            $this->coupon($request, 'REQUEST10');

            // One night with a custom rate shows that bookings use the F2 calendar price.
            $request->calendarDays()->firstOrCreate(
                ['calendar_date' => today()->addDays(10)->toDateString()],
                ['is_available' => true, 'nightly_rate' => 7500],
            );

            // One booking of each kind, made through the real workflow.
            foreach ([$instant, $request] as $property) {
                if (! $property->bookings()->where('guest_id', $otherGuest->id)->exists()) {
                    app(BookingService::class)->book($otherGuest, $property, [
                        'check_in' => today()->addDays(20)->toDateString(),
                        'check_out' => today()->addDays(23)->toDateString(),
                        'guest_count' => 2,
                        'guest_message' => 'We are visiting family and expect to arrive in the afternoon.',
                    ]);
                }
            }
        });
    }

    private function user(string $email, string $name, string $role): User
    {
        return User::query()->firstOrCreate(['email' => $email], [
            'name' => $name, 'role' => $role, 'password' => 'RoostDemo123!',
        ]);
    }

    private function property(User $host, string $title, string $location, int $rate, bool $instantBook): Property
    {
        $property = Property::query()->firstOrCreate(['host_id' => $host->id, 'title' => $title], [
            'description' => 'A calm, comfortable place with a shaded courtyard and everything you need for a short stay.',
            'location' => $location, 'nightly_rate' => $rate, 'guest_capacity' => 4, 'status' => 'published',
            'cover_image_url' => '/images/roost-courtyard.webp', 'instant_book' => $instantBook,
        ]);

        if ($property->wasRecentlyCreated) {
            $property->rooms()->create(['name' => 'Main bedroom', 'room_type' => 'bedroom'])
                ->beds()->create(['bed_type' => 'queen', 'quantity' => 2]);
        }

        return $property;
    }

    private function coupon(Property $property, string $code): void
    {
        Promotion::query()->firstOrCreate(['code' => $code], [
            'host_id' => $property->host_id, 'property_id' => $property->id,
            'name' => 'Ten percent off', 'promotion_type' => Promotion::TYPE_GENERAL,
            'application_method' => Promotion::METHOD_CODE,
            'discount_type' => Promotion::DISCOUNT_PERCENTAGE, 'discount_value' => 10,
            'minimum_nights' => 2, 'starts_at' => today(), 'ends_at' => today()->addMonths(6)->endOfDay(),
            'per_guest_limit' => 3, 'status' => Promotion::STATUS_ACTIVE,
        ]);
    }
}
