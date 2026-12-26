<?php

namespace App\Http\Controllers\Messaging;

use App\Exceptions\MessageConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Messaging\InboxRequest;
use App\Http\Requests\Messaging\StartConversationRequest;
use App\Models\Conversation;
use App\Models\Property;
use App\Services\MessagingQueryService;
use App\Services\MessagingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ConversationController extends Controller
{
    public static function unavailable(Request $request): JsonResponse|RedirectResponse
    {
        // A missing nested message must not imply that its existing chat vanished.
        abort_if($request->route('conversation') instanceof Conversation, 404);
        $notice = 'This conversation is no longer available. It may have been deleted.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $notice,
                'code' => 'conversation_unavailable',
                'redirect_url' => route('messages.index', ['conversation_unavailable' => 1]),
            ], 410)->header('Cache-Control', 'private, no-store');
        }

        return redirect()->route('messages.index')->with('status', $notice)
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(
        StartConversationRequest $request,
        MessagingService $messaging,
        MessagingQueryService $queries,
    ): JsonResponse|RedirectResponse {
        $validated = $request->validated();

        try {
            $message = $messaging->startConversation(
                $request->user(),
                Property::query()->findOrFail($validated['property_id']),
                $validated['body'],
                $validated['client_message_id'],
            );
        } catch (MessageConflictException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            return back()->withErrors(['body' => $exception->getMessage()])->withInput();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'conversation' => $queries->conversation($message->conversation, $request->user()),
                'message' => $queries->messagePayload($message, $request->user()),
            ], 201);
        }

        return redirect()
            ->route('messages.show', $message->conversation)
            ->with('status', 'Your message was sent.');
    }

    public function show(
        InboxRequest $request,
        Conversation $conversation,
        MessagingQueryService $queries,
    ): View {
        Gate::authorize('view', $conversation);

        return view('messages.index', [
            'user' => $request->user(),
            'isHost' => $request->user()->role === 'host',
            'inbox' => $queries->inbox($request->user()),
            'selectedConversation' => $queries->conversation($conversation, $request->user()),
            'history' => $queries->history($conversation, $request->user()),
            'searchResults' => null,
        ]);
    }

    public function destroy(Conversation $conversation): RedirectResponse
    {
        Gate::authorize('delete', $conversation);
        $conversation->delete();

        return redirect()
            ->route('messages.index')
            ->with('status', 'The conversation and its messages were deleted.');
    }
}
