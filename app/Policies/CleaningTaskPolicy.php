<?php

namespace App\Policies;

use App\Models\CleaningTask;
use App\Models\User;

class CleaningTaskPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'host';
    }

    public function view(User $user, CleaningTask $task): bool
    {
        return $user->role === 'host' && (int) $task->property->host_id === (int) $user->id;
    }

    public function update(User $user, CleaningTask $task): bool
    {
        return $this->view($user, $task);
    }
}
