<?php

namespace App\Policies;

use App\Models\Dispute;
use App\Models\User;

class DisputePolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['guest', 'host', 'admin'], true);
    }

    public function view(User $user, Dispute $dispute): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ((int) $dispute->opened_by_id === (int) $user->id || (int) $dispute->against_user_id === (int) $user->id) {
            return true;
        }

        $dispute->loadMissing('property');

        return $dispute->property !== null && (
            $user->hasPropertyPermission($dispute->property, 'can_manage_bookings')
            || $user->hasPropertyPermission($dispute->property, 'can_manage_deposits')
        );
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['guest', 'host'], true);
    }

    public function reply(User $user, Dispute $dispute): bool
    {
        return $dispute->isOpen() && $this->view($user, $dispute);
    }

    public function escalate(User $user, Dispute $dispute): bool
    {
        return $dispute->isOpen()
            && $dispute->status !== Dispute::STATUS_UNDER_MEDIATION
            && $user->role !== 'admin'
            && $this->view($user, $dispute);
    }

    public function mediate(User $user, Dispute $dispute): bool
    {
        return $user->role === 'admin' && $dispute->isOpen();
    }

    public function reopen(User $user, Dispute $dispute): bool
    {
        return $user->role === 'admin' && $dispute->isResolved();
    }

    public function viewInternalNotes(User $user, Dispute $dispute): bool
    {
        return $user->role === 'admin';
    }
}
