<?php

namespace App\Services;

use App\Models\User;

class NotificationInboxService
{
    /**
     * Access codes and Wi-Fi passwords are not stored in notifications. The inbox reads
     * them from the user's own bookings, so a revoked code disappears here as well.
     */
    public function inboxFor(User $user, bool $unreadOnly): array
    {
        $notifications = ($unreadOnly ? $user->unreadNotifications() : $user->notifications())
            ->paginate(15)->withQueryString();

        return [
            'notifications' => $notifications,
            'bookings' => $user->bookings()
                ->whereKey($notifications->pluck('data.booking_id')->filter()->unique()->values())
                ->with(['property.checkInGuide', 'accessCode'])
                ->get()->keyBy('id'),
            'unreadCount' => $user->unreadNotifications()->count(),
        ];
    }
}
