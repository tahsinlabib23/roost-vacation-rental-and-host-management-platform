<?php

namespace App\Http\Controllers\Messaging;

use App\Exceptions\MessageConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Messaging\MessageHistoryRequest;
use App\Http\Requests\Messaging\SendMessageRequest;
use App\Http\Requests\Messaging\UpdateMessageRequest;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\MessagingQueryService;
use App\Services\MessagingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MessageController extends Controller
{
    public function index(
        MessageHistoryRequest $request,
        Conversation $conversation,
        MessagingQueryService $queries,
    ): JsonResponse {
        Gate::authorize('poll', $conversation);
        $validated = $request->validated();

        return response()->json($queries->history(
            $conversation,
            $request->user(),
            isset($validated['before_id']) ? (int) $validated['before_id'] : null,
            isset($validated['after_id']) ? (int) $validated['after_id'] : null,
            $validated['sync_ids'] ?? [],
        ));
    }

    public function store(
        SendMessageRequest $request,
        Conversation $conversation,
        MessagingService $messaging,
        MessagingQueryService $queries,
    ): JsonResponse|RedirectResponse {
        Gate::authorize('send', $conversation);
        $validated = $request->validated();

        try {
            $message = $messaging->sendMessage(
                $request->user(),
                $conversation,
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
                'message' => $queries->messagePayload($message, $request->user()),
            ], 201);
        }

        return redirect()
            ->route('messages.show', $conversation)
            ->with('status', 'Message sent.');
    }

    public function update(
        UpdateMessageRequest $request,
        Conversation $conversation,
        Message $message,
        MessagingService $messaging,
        MessagingQueryService $queries,
    ): JsonResponse {
        $message = $messaging->updateMessage($request->user(), $conversation, $message, $request->validated('body'));

        return response()->json(['message' => $queries->messagePayload($message, $request->user())]);
    }

    public function destroy(
        Request $request,
        Conversation $conversation,
        Message $message,
        MessagingService $messaging,
        MessagingQueryService $queries,
    ): JsonResponse {
        Gate::authorize('delete', $message);
        $message = $messaging->deleteMessage($request->user(), $conversation, $message);

        return response()->json(['message' => $queries->messagePayload($message, $request->user())]);
    }
}
