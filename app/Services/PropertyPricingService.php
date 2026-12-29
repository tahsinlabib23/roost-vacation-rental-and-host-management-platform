<?php

namespace App\Services;

use App\Models\Property;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class PropertyPricingService
{
    private const BLOCKING_BOOKING_STATUSES = ['pending', 'confirmed'];

    /**
     * Build a Monday-first, six-week calendar for a property.
     *
     * @return array{days: array<int, array<string, mixed>>, month: CarbonImmutable}
     */
    public function calendarForMonth(Property $property, CarbonImmutable $month): array
    {
        $month = $month->startOfMonth();
        $gridStart = $month->subDays($month->dayOfWeekIso - 1);
        $gridEndExclusive = $gridStart->addDays(42);

        $calendarDays = $property->calendarDays()
            ->whereBetween('calendar_date', [$gridStart->toDateString(), $gridEndExclusive->subDay()->toDateString()])
            ->get()
            ->keyBy(fn ($day) => $day->calendar_date->toDateString());

        $bookings = $this->blockingBookings($property, $gridStart, $gridEndExclusive);
        $today = CarbonImmutable::today();
        $baseMinNights = max(1, (int) ($property->minimum_nights ?? 1));
        $days = [];

        for ($offset = 0; $offset < 42; $offset++) {
            $date = $gridStart->addDays($offset);
            $key = $date->toDateString();
            $calendarDay = $calendarDays->get($key);
            $booking = $this->bookingForDate($bookings, $key);

            if ($booking) {
                $status = $booking->status === 'pending' ? 'pending' : 'booked';
                $statusLabel = $booking->status === 'pending' ? 'Request pending' : 'Reserved';
            } elseif ($calendarDay && !$calendarDay->is_available) {
                $status = 'blocked';
                $statusLabel = 'Blocked';
            } elseif ($date->lt($today)) {
                $status = 'past';
                $statusLabel = 'Past date';
            } else {
                $status = 'available';
                $statusLabel = 'Available';
            }

            $hasOverride = $calendarDay?->nightly_rate !== null;
            $hasMinNightsOverride = $calendarDay?->minimum_nights !== null;
            $days[] = [
                'date' => $date,
                'date_key' => $key,
                'day_number' => $date->day,
                'in_month' => $date->month === $month->month,
                'status' => $status,
                'status_label' => $statusLabel,
                'nightly_rate' => (float) ($hasOverride ? $calendarDay->nightly_rate : $property->nightly_rate),
                'has_rate_override' => $hasOverride,
                'minimum_nights' => (int) ($hasMinNightsOverride ? $calendarDay->minimum_nights : $baseMinNights),
                'has_min_nights_override' => $hasMinNightsOverride,
                'block_reason' => $calendarDay?->block_reason,
            ];
        }

        return ['days' => $days, 'month' => $month];
    }

    /**
     * Quote nights from check-in inclusive to check-out exclusive.
     *
     * @return array<string, mixed>
     */
    public function quote(Property $property, CarbonImmutable $checkIn, CarbonImmutable $checkOut): array
    {
        $lastNight = $checkOut->subDay();
        $calendarDays = $property->calendarDays()
            ->whereBetween('calendar_date', [$checkIn->toDateString(), $lastNight->toDateString()])
            ->get()
            ->keyBy(fn ($day) => $day->calendar_date->toDateString());
        $bookings = $this->blockingBookings($property, $checkIn, $checkOut);
        $breakdown = [];
        $unavailableDates = [];
        $subtotal = 0.0;
        $baseMinNights = max(1, (int) ($property->minimum_nights ?? 1));
        $requiredMinimumNights = $baseMinNights;

        for ($date = $checkIn; $date->lt($checkOut); $date = $date->addDay()) {
            $key = $date->toDateString();
            $calendarDay = $calendarDays->get($key);
            $booking = $this->bookingForDate($bookings, $key);
            $isAvailable = (!$calendarDay || $calendarDay->is_available) && !$booking;
            $hasOverride = $calendarDay?->nightly_rate !== null;
            $nightlyRate = (float) ($hasOverride ? $calendarDay->nightly_rate : $property->nightly_rate);
            $nightMinNights = (int) ($calendarDay?->minimum_nights ?? $baseMinNights);
            $requiredMinimumNights = max($requiredMinimumNights, $nightMinNights);

            $subtotal += $nightlyRate;
            if (!$isAvailable) {
                $unavailableDates[] = $key;
            }

            $breakdown[] = [
                'date' => $key,
                'nightly_rate' => round($nightlyRate, 2),
                'rate_source' => $hasOverride ? 'Custom nightly rate' : 'Base nightly rate',
                'minimum_nights' => $nightMinNights,
                'available' => $isAvailable,
                'unavailable_reason' => $booking
                    ? ($booking->status === 'pending' ? 'A booking request is awaiting a decision.' : 'This night is reserved.')
                    : (($calendarDay && !$calendarDay->is_available) ? ($calendarDay->block_reason ?: 'This night is blocked by the host.') : null),
            ];
        }

        $nights = count($breakdown);
        $meetsMinimumStay = $nights >= $requiredMinimumNights;
        $minimumStayMessage = $meetsMinimumStay
            ? null
            : "Minimum stay for these dates is {$requiredMinimumNights} ".($requiredMinimumNights === 1 ? 'night' : 'nights').'.';

        return [
            'available' => $unavailableDates === [] && $meetsMinimumStay,
            'check_in' => $checkIn->toDateString(),
            'check_out' => $checkOut->toDateString(),
            'nights' => $nights,
            'minimum_nights' => $requiredMinimumNights,
            'meets_minimum_stay' => $meetsMinimumStay,
            'minimum_stay_message' => $minimumStayMessage,
            'nightly_subtotal' => round($subtotal, 2),
            'unavailable_dates' => $unavailableDates,
            'breakdown' => $breakdown,
            'price_note' => 'Nightly subtotal before promotions, taxes, or other fees.',
        ];
    }

    private function blockingBookings(Property $property, CarbonImmutable $start, CarbonImmutable $endExclusive): Collection
    {
        return $property->bookings()
            ->whereIn('status', self::BLOCKING_BOOKING_STATUSES)
            // A request past its answer deadline no longer holds its dates (F4).
            ->where(fn ($query) => $query
                ->where('status', '!=', 'pending')
                ->orWhereNull('expires_at')
                ->orWhere('expires_at', '>', now()))
            ->whereDate('check_in', '<', $endExclusive->toDateString())
            ->whereDate('check_out', '>', $start->toDateString())
            ->get(['id', 'check_in', 'check_out', 'status']);
    }

    private function bookingForDate(Collection $bookings, string $date): mixed
    {
        return $bookings->first(
            fn ($booking) => $date >= $booking->check_in->format('Y-m-d')
                && $date < $booking->check_out->format('Y-m-d')
        );
    }
}
