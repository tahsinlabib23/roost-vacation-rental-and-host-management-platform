<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

class MessagePolicy
{
    public function update(User $user, Message $message): bool
    {
        return $message->deleted_at === null && $this->delete($user, $message);
    }

    public function delete(User $user, Message $message): bool
    {
        return $message->sender_id === $user->id
            && (new ConversationPolicy)->view($user, $message->conversation);
    }
}
