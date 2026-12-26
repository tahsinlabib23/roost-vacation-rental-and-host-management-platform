<?php

namespace App\Policies;

use App\Models\SecurityDeposit;
use App\Models\User;

class SecurityDepositPolicy
{
    public function view(User $user, SecurityDeposit $deposit): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ((int) $deposit->guest_id === (int) $user->id || (int) $deposit->host_id === (int) $user->id) {
            return true;
        }

        $deposit->loadMissing('property');

        return $deposit->property !== null && $user->hasPropertyPermission($deposit->property, 'can_manage_deposits');
    }

    public function manage(User $user, SecurityDeposit $deposit): bool
    {
        if ((int) $deposit->host_id === (int) $user->id) {
            return true;
        }

        $deposit->loadMissing('property');

        return $deposit->property !== null && $user->hasPropertyPermission($deposit->property, 'can_manage_deposits');
    }

    public function dispute(User $user, SecurityDeposit $deposit): bool
    {
        return (int) $deposit->guest_id === (int) $user->id;
    }

    public function resolve(User $user, SecurityDeposit $deposit): bool
    {
        return $user->role === 'admin';
    }

    public function delete(User $user, SecurityDeposit $deposit): bool
    {
        return $user->role === 'admin' || $this->manage($user, $deposit);
    }
}
