<?php

namespace App\Services;

use App\Models\Booking;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class CancellationRefundCalculator
{
    /** Calculate the entitlement from the terms and discounted total saved on the booking. */
    public function calculate(Booking $booking, ?CarbonInterface $at = null): array
    {
        $at = $at ? CarbonImmutable::instance($at) : CarbonImmutable::now();
        if (! in_array($booking->status, [Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED], true)) {
            $this->fail('Only a pending request or confirmed booking can be cancelled.');
        }
        if ($booking->status === Booking::STATUS_PENDING && $booking->expires_at?->lte($at)) {
            $this->fail('This booking request has already expired.');
        }

        $snapshot = $booking->cancellation_policy_snapshot;
        if (! is_array($snapshot) || empty($snapshot['check_in_at']) || ! isset($snapshot['tiers'])) {
            $this->fail('The saved cancellation terms are unavailable. Please contact support.');
        }
        $checkIn = CarbonImmutable::parse($snapshot['check_in_at']);
        if ($at->gte($checkIn)) {
            $this->fail('A stay cannot be cancelled once its booked check-in time has arrived.');
        }

        $pending = $booking->status === Booking::STATUS_PENDING;
        $percentage = 100;
        if (! $pending) {
            $percentage = $snapshot['otherwise_refund_percentage'];
            foreach ($snapshot['tiers'] as $tier) {
                if ($at->lte($checkIn->subHours($tier['hours_before_check_in']))) {
                    $percentage = $tier['refund_percentage'];
                    break;
                }
            }
        }

        // Work in whole paisa so refund + retained always equals the saved total.
        [$whole, $fraction] = explode('.', $booking->total_amount);
        $total = (int) $whole * 100 + (int) $fraction;
        if (str_starts_with($booking->total_amount, '-') || $total < 0
            || ! is_int($percentage) || $percentage < 0 || $percentage > 100) {
            $this->fail('The saved cancellation amounts are invalid. Please contact support.');
        }
        $refund = intdiv($total * $percentage + 50, 100);

        return [
            'type' => $pending ? Booking::CANCELLATION_WITHDRAWN : Booking::CANCELLATION_GUEST,
            'policy_snapshot' => $snapshot,
            'original_amount' => $this->decimal($total),
            'refund_percentage' => $percentage,
            'refund_amount' => $this->decimal($refund),
            'retained_amount' => $this->decimal($total - $refund),
        ];
    }

    private function decimal(int $paisa): string
    {
        return intdiv($paisa, 100).'.'.str_pad((string) ($paisa % 100), 2, '0', STR_PAD_LEFT);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['cancellation' => $message]);
    }
}
