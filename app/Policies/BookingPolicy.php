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
}
