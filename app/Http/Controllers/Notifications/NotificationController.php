<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use App\Services\NotificationInboxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request, NotificationInboxService $inbox): View
    {
        $filter = $request->validate(['filter' => ['nullable', Rule::in(['all', 'unread'])]])['filter'] ?? 'all';

        return view('notifications.index', [
            ...$inbox->inboxFor($request->user(), $filter === 'unread'),
            'filter' => $filter,
        ]);
    }

    public function markAsRead(DatabaseNotification $notification): RedirectResponse
    {
        Gate::authorize('update', $notification);
        $notification->markAsRead();

        return back(fallback: route('notifications.index'))->with('status', 'Marked as read.');
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return redirect()->route('notifications.index')->with('status', 'All notifications marked as read.');
    }
}
