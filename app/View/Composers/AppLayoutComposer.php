<?php

namespace App\View\Composers;

use App\Models\Property;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class AppLayoutComposer
{
    public function compose(View $view): void
    {
        $user = Auth::user();
        $isHost = $user?->role === 'host';

        $view->with([
            'user' => $user,
            'isHost' => $isHost,
            'isAdmin' => $user?->role === 'admin',
            'featuresUnlocked' => $user && in_array($user->role, ['guest', 'host'], true) && $user->isFullyVerified(),
            'propertyCount' => $isHost
                ? Property::query()->where('host_id', $user->id)->count()
                : 0,
            // Only guests receive stay reminders.
            'unreadNotificationCount' => $user?->role === 'guest'
                ? $user->unreadNotifications()->count()
                : 0,
        ]);
    }
}
