<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WishlistCollection;

class WishlistCollectionPolicy
{
    public function view(User $user, WishlistCollection $collection): bool
    {
        return (int) $collection->user_id === (int) $user->id || $collection->is_public;
    }

    public function update(User $user, WishlistCollection $collection): bool
    {
        return (int) $collection->user_id === (int) $user->id;
    }

    public function delete(User $user, WishlistCollection $collection): bool
    {
        return (int) $collection->user_id === (int) $user->id;
    }
}
