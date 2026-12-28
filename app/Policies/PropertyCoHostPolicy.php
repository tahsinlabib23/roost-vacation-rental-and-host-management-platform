<?php

namespace App\Policies;

use App\Models\PropertyCoHost;
use App\Models\User;

class PropertyCoHostPolicy
{
    public function manage(User $user, PropertyCoHost $coHost): bool
    {
        return (int) $coHost->owner_id === (int) $user->id;
    }

    public function respond(User $user, PropertyCoHost $coHost): bool
    {
        return (int) $coHost->co_host_id === (int) $user->id
            || mb_strtolower($coHost->invited_email) === mb_strtolower($user->email);
    }
}
