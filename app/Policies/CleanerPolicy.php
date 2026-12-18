<?php

namespace App\Policies;

use App\Models\Cleaner;
use App\Models\User;

class CleanerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'host';
    }

    public function create(User $user): bool
    {
        return $user->role === 'host';
    }

    public function update(User $user, Cleaner $cleaner): bool
    {
        return $user->role === 'host' && (int) $cleaner->host_id === (int) $user->id;
    }

    public function delete(User $user, Cleaner $cleaner): bool
    {
        return $this->update($user, $cleaner);
    }
}
