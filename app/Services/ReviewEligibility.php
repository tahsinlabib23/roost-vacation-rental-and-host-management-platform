<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class ReviewEligibility
{
    public function openWindow(Builder $query): Builder
    {
        // MySQL DATE_ADD clamps month-end dates, matching addMonthNoOverflow().
        return $query->where('status', Booking::STATUS_COMPLETED)
            ->whereDate('check_out', '<', today()->toDateString())
            ->whereRaw('DATE_ADD(check_out, INTERVAL 1 MONTH) >= ?', [today()->toDateString()]);
    }

    public function isParticipant(Booking $booking, User $user): bool
    {
        return ($user->role === 'guest' && (int) $booking->guest_id === (int) $user->id)
            || ($user->role === 'host' && (int) $booking->property?->host_id === (int) $user->id);
    }

    public function deadline(Booking $booking): ?CarbonInterface
    {
        return $booking->check_out?->copy()->addMonthNoOverflow()->endOfDay();
    }

    public function unavailableReason(Booking $booking, User $user): ?string
    {
        if ($reason = $this->windowUnavailableReason($booking, $user)) {
            return $reason;
        }
        if ($booking->reviews()->where('reviewer_id', $user->id)->exists()) {
            return 'You have already reviewed this stay.';
        }

        return null;
    }

    public function windowUnavailableReason(Booking $booking, User $user): ?string
    {
        if (! $this->isParticipant($booking, $user)) {
            return 'Only the guest and host of this booking may review it.';
        }
        if (! $this->isCompletedStay($booking)) {
            return 'Reviews open after a completed stay and its checkout date.';
        }
        if (now()->gt($this->deadline($booking))) {
            return 'The one-month review period has ended.';
        }

        return null;
    }

    public function isCompletedStay(Booking $booking): bool
    {
        return $booking->status === Booking::STATUS_COMPLETED
            && $booking->check_out !== null
            && $booking->check_out->lt(today());
    }
}
