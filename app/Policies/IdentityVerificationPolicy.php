<?php

namespace App\Policies;

use App\Models\IdentityVerification;
use App\Models\User;

class IdentityVerificationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function review(User $user, IdentityVerification $submission): bool
    {
        return $user->role === 'admin';
    }

    public function viewPortal(User $user): bool
    {
        return in_array($user->role, ['guest', 'host'], true);
    }

    public function create(User $user): bool
    {
        return $this->viewPortal($user) && ($user->hasLegacyVerificationExemption() || (
            $user->email_verified_at !== null && filled($user->phone_number) && $user->phone_verified_at !== null
        ));
    }

    public function view(User $user, IdentityVerification $submission): bool
    {
        return $user->role === 'admin' || ($this->viewPortal($user) && (int) $submission->user_id === (int) $user->id);
    }
}
