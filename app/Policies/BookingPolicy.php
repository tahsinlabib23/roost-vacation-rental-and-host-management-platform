<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\Property;
use App\Models\User;

class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'guest';
    }

    public function view(User $user, Booking $booking): bool
    {
        return $user->role === 'guest' && (int) $booking->guest_id === (int) $user->id;
    }

    public function create(User $user, Property $property): bool
    {
        return $user->role === 'guest' && $property->status === 'published';
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $this->view($user, $booking);
    }

    public function viewAnyAsHost(User $user): bool
    {
        return $user->role === 'host';
    }

    public function viewAsHost(User $user, Booking $booking): bool
    {
        return $this->hosts($user, $booking);
    }

    public function approve(User $user, Booking $booking): bool
    {
        return $this->hosts($user, $booking);
    }

    public function reject(User $user, Booking $booking): bool
    {
        return $this->hosts($user, $booking);
    }

    public function complete(User $user, Booking $booking): bool
    {
        return $this->hosts($user, $booking);
    }

    /** The guide stays readable after the stay; the access code does not. */
    public function viewCheckIn(User $user, Booking $booking): bool
    {
        return $this->view($user, $booking)
            && in_array($booking->status, [Booking::STATUS_CONFIRMED, Booking::STATUS_COMPLETED], true);
    }

    public function viewAccessCode(User $user, Booking $booking): bool
    {
        return $this->view($user, $booking) && $booking->status === Booking::STATUS_CONFIRMED;
    }

    public function manageAccessCode(User $user, Booking $booking): bool
    {
        return $this->hosts($user, $booking);
    }

    private function hosts(User $user, Booking $booking): bool
    {
        return $user->role === 'host' && (int) $booking->property->host_id === (int) $user->id;
    }
}
