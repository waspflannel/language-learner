<?php

namespace App\Http\Controllers;

use App\Exceptions\GenerationException;
use App\Models\ChatSession;
use App\Services\Chat\ChatSessions;
use App\Services\Generation\ClaudeJsonClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ChatController extends Controller
{
    public function index(Request $request, ChatSessions $chats, ClaudeJsonClient $claude): Response
    {
        return Inertia::render('chat/index', [
            'chats' => $chats->summaries($request->user()),
            'defaultLanguage' => $request->user()->decks()->orderBy('name')->value('language') ?? 'Levantine Arabic',
            'levels' => ChatSession::LEVELS,
            'aiEnabled' => $claude->isConfigured(),
        ]);
    }

    public function store(Request $request, ChatSessions $chats): RedirectResponse
    {
        $data = $request->validate(ChatSessions::startRules());

        try {
            $session = $chats->start($request->user(), $data);
        } catch (GenerationException $e) {
            return back()->withErrors(['generation' => $e->getMessage()]);
        }

        return to_route('chat.show', $session);
    }

    public function show(Request $request, ChatSession $chatSession, ChatSessions $chats, ClaudeJsonClient $claude): Response
    {
        abort_unless($chatSession->user_id === $request->user()->id, 404);

        return Inertia::render('chat/show', [
            'chat' => $chats->details($chatSession),
            'maxMessageLength' => ChatSessions::MAX_MESSAGE_LENGTH,
            'aiEnabled' => $claude->isConfigured(),
        ]);
    }

    public function destroy(Request $request, ChatSession $chatSession): RedirectResponse
    {
        abort_unless($chatSession->user_id === $request->user()->id, 404);

        $chatSession->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Chat deleted.']);

        return to_route('chat.index');
    }
}
