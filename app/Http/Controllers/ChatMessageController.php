<?php

namespace App\Http\Controllers;

use App\Exceptions\GenerationException;
use App\Models\ChatSession;
use App\Services\Chat\ChatSessions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ChatMessageController extends Controller
{
    public function scenario(Request $request, ChatSession $chatSession, ChatSessions $chats): RedirectResponse
    {
        abort_unless($chatSession->user_id === $request->user()->id, 404);
        $data = $request->validate(ChatSessions::messageRules());

        try {
            $chats->replyInScenario($chatSession, $data['content']);
        } catch (GenerationException $e) {
            return back()->withErrors(['scenario' => $e->getMessage()]);
        }

        return back();
    }

    public function tutor(Request $request, ChatSession $chatSession, ChatSessions $chats): RedirectResponse
    {
        abort_unless($chatSession->user_id === $request->user()->id, 404);
        $data = $request->validate(ChatSessions::messageRules());

        try {
            $chats->askTutor($chatSession, $data['content']);
        } catch (GenerationException $e) {
            return back()->withErrors(['tutor' => $e->getMessage()]);
        }

        return back();
    }
}
