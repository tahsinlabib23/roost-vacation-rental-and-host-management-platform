<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;

class PropertyPolicy
{
    public function create(User $user): bool
    {
        return $user->role === 'host';
    }

    public function update(User $user, Property $property): bool
    {
        if ($user->role === 'host' && (int) $property->host_id === (int) $user->id) {
            return true;
        }

        return $user->hasPropertyPermission($property, 'can_manage_listing');
    }

    public function browse(User $user): bool
    {
        return $user->role === 'guest';
    }

    public function view(User $user, Property $property): bool
    {
        return $this->viewCalendar($user, $property);
    }

    public function manageCheckInGuide(User $user, Property $property): bool
    {
        return $this->update($user, $property);
    }

    public function viewCalendar(User $user, Property $property): bool
    {
        return $this->updateCalendar($user, $property)
            || ($user->role === 'guest' && $property->status === 'published');
    }

    public function updateCalendar(User $user, Property $property): bool
    {
        return $user->role === 'host' && $property->host_id === $user->id;
    }
}
