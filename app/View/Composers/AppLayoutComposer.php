<?php

namespace App\View\Composers;

use App\Models\Dispute;
use App\Models\Property;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class AppLayoutComposer
{
    public function compose(View $view): void
    {
        $user = Auth::user();
        $isHost = $user?->role === 'host';
        $isAdmin = $user?->role === 'admin';

        $isActiveCoHost = $user
            ? \App\Models\PropertyCoHost::query()
                ->where('co_host_id', $user->id)
                ->where('status', \App\Models\PropertyCoHost::STATUS_ACTIVE)
                ->exists()
            : false;

        $hasCoHostAccess = $isActiveCoHost || ($user && \App\Models\PropertyCoHost::query()
            ->where(function ($q) use ($user) {
                $q->where('co_host_id', $user->id)
                    ->orWhere('invited_email', $user->email);
            })
            ->where('status', \App\Models\PropertyCoHost::STATUS_PENDING)
            ->exists());

        $accountRoleLabel = match (true) {
            $isAdmin => 'Admin account',
            $isHost => 'Host account',
            $isActiveCoHost => 'Co-host account',
            default => ucfirst($user?->role ?? 'guest') . ' account',
        };

        $canViewEarnings = $isHost || ($user && \App\Models\PropertyCoHost::query()
            ->where('co_host_id', $user->id)
            ->where('status', \App\Models\PropertyCoHost::STATUS_ACTIVE)
            ->where('can_view_earnings', true)
            ->exists());

        $view->with([
            'user' => $user,
            'isHost' => $isHost,
            'featuresUnlocked' => $user && in_array($user->role, ['guest', 'host'], true) && $user->isFullyVerified(),
            'isAdmin' => $isAdmin,
            'isActiveCoHost' => $isActiveCoHost,
            'hasCoHostAccess' => $hasCoHostAccess,
            'accountRoleLabel' => $accountRoleLabel,
            'canViewEarnings' => $canViewEarnings,
            'propertyCount' => $isHost
                ? Property::query()->where('host_id', $user->id)->count()
                : 0,
            // Only guests receive stay reminders.
            'unreadNotificationCount' => $user?->role === 'guest'
                ? $user->unreadNotifications()->count()
                : 0,
            'openDisputesCount' => $user
                ? ($isAdmin
                    ? Dispute::query()->open()->count()
                    : Dispute::query()->open()->where(function ($query) use ($user): void {
                        $query->where('opened_by_id', $user->id)
                            ->orWhere('against_user_id', $user->id);
                    })->count())
                : 0,
        ]);
    }
}
