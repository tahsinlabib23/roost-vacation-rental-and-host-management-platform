<?php

namespace App\Policies;

use App\Models\Promotion;
use App\Models\User;

class PromotionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'host';
    }

    public function view(User $user, Promotion $promotion): bool
    {
        return $this->owns($user, $promotion);
    }

    public function create(User $user): bool
    {
        return $user->role === 'host';
    }

    public function update(User $user, Promotion $promotion): bool
    {
        return $this->owns($user, $promotion);
    }

    public function activate(User $user, Promotion $promotion): bool
    {
        return $this->owns($user, $promotion);
    }

    public function pause(User $user, Promotion $promotion): bool
    {
        return $this->owns($user, $promotion);
    }

    public function delete(User $user, Promotion $promotion): bool
    {
        return $this->owns($user, $promotion);
    }

    private function owns(User $user, Promotion $promotion): bool
    {
        return $user->role === 'host' && $promotion->host_id === $user->id;
    }
}
