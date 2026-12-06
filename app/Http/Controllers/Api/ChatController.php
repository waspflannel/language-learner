<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ChatMessageRequest;
use App\Http\Requests\Api\StartChatRequest;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Services\Chat\ChatSessions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ChatController extends Controller
{
    public function __construct(private ChatSessions $chats) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->chats->summaries($request->user())]);
    }

    /**
     * Generate a scenario with Claude and open it with the partner's first line.
     */
    public function store(StartChatRequest $request): JsonResponse
    {
        $session = $this->chats->start($request->user(), $request->validated());

        return response()->json(['data' => $this->chats->details($session)], 201);
    }

    public function show(Request $request, ChatSession $session): JsonResponse
    {
        abort_unless($session->user_id === $request->user()->id, 404);

        return response()->json(['data' => $this->chats->details($session)]);
    }

    /**
     * Say something in the scenario or ask the tutor; answers with the whole chat, reply included.
     */
    public function message(ChatMessageRequest $request, ChatSession $session): JsonResponse
    {
        abort_unless($session->user_id === $request->user()->id, 404);
        $content = $request->validated('content');

        if ($request->validated('thread') === ChatMessage::THREAD_TUTOR) {
            $this->chats->askTutor($session, $content);
        } else {
            $this->chats->replyInScenario($session, $content);
        }

        return response()->json(['data' => $this->chats->details($session)]);
    }

    public function destroy(Request $request, ChatSession $session): Response
    {
        abort_unless($session->user_id === $request->user()->id, 404);
        $session->delete();

        return response()->noContent();
    }
}
