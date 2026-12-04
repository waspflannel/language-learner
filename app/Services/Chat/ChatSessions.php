<?php

namespace App\Services\Chat;

use App\Exceptions\GenerationException;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\User;
use App\Services\Generation\ClaudeJsonClient;
use App\Services\Generation\LanguageRegistry;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Chat mode: Claude writes a role-play scenario, plays the other person in
 * it, and answers questions as an English-speaking tutor on the side.
 *
 * A turn is stored only once Claude has answered, the learner's message and
 * the reply together, so a failed call leaves nothing behind and retrying the
 * same text can never duplicate it.
 *
 * ponytail: each reply arrives in one blocking request; switch to SSE streaming if waiting for whole replies feels slow.
 */
class ChatSessions
{
    public const MAX_MESSAGE_LENGTH = 1000;

    public const MAX_MESSAGES_PER_SESSION = 200;

    /** Scenario messages sent with each scenario turn. */
    private const SCENARIO_HISTORY = 20;

    /** Scenario messages the tutor sees as context. */
    private const TUTOR_SCENARIO_CONTEXT = 10;

    /** Tutor messages sent with each tutor turn. */
    private const TUTOR_HISTORY = 10;

    // The model always thinks and thinking counts against max_tokens, so these
    // leave room for it; the prompts keep the visible replies short.
    private const SCENARIO_MAX_TOKENS = 1024;

    private const TUTOR_MAX_TOKENS = 2048;

    private const GENERATION_MAX_TOKENS = 2048;

    /** The Messages API needs a user turn before the partner's opening line. */
    private const SCENARIO_STARTS = '(The scenario starts.)';

    public function __construct(
        private ClaudeJsonClient $claude,
        private LanguageRegistry $languages,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function startRules(): array
    {
        return [
            'language' => ['required', 'string', 'max:255'],
            'level' => ['required', Rule::in(ChatSession::LEVELS)],
            'topic' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function messageRules(): array
    {
        return [
            'content' => ['required', 'string', 'max:'.self::MAX_MESSAGE_LENGTH],
        ];
    }

    /**
     * Generate a scenario and store it with the partner's opening line.
     *
     * @param  array<string, mixed>  $input  validated with startRules()
     *
     * @throws GenerationException with a user-friendly message
     */
    public function start(User $user, array $input): ChatSession
    {
        $language = $this->languages->chatPromptFor($input['language']);
        $topic = filled($input['topic'] ?? null) ? trim($input['topic']) : null;

        $result = $this->claude->complete(
            "You design short role-play scenarios for a learner of {$language['language']}. {$language['chat']}"
                .' The title, setting and roles are in English; the opening line is in the target language. Output only JSON matching the schema.',
            $this->scenarioPrompt($topic, $input['level']),
            ClaudeJsonClient::object([
                'title' => ['type' => 'string'],
                'setting' => ['type' => 'string'],
                'user_role' => ['type' => 'string'],
                'partner_role' => ['type' => 'string'],
                'opening_line' => ['type' => 'string'],
            ]),
            effort: 'low',
            maxTokens: self::GENERATION_MAX_TOKENS,
        );

        $scenario = $this->scenarioFrom($result['data']);

        return DB::transaction(function () use ($user, $input, $topic, $scenario, $result) {
            $session = $user->chatSessions()->create([
                'language' => trim($input['language']),
                'level' => $input['level'],
                'topic' => $topic,
                'title' => mb_substr($scenario['title'], 0, 255),
                'setting' => $scenario['setting'],
                'user_role' => mb_substr($scenario['user_role'], 0, 255),
                'partner_role' => mb_substr($scenario['partner_role'], 0, 255),
                'model' => $result['model'],
            ]);

            $session->messages()->create([
                'thread' => ChatMessage::THREAD_SCENARIO,
                'role' => ChatMessage::ROLE_ASSISTANT,
                'content' => $scenario['opening_line'],
            ]);

            return $session;
        });
    }

    /**
     * The learner says something in the scenario; the partner answers in character.
     *
     * @throws GenerationException with a user-friendly message
     */
    public function replyInScenario(ChatSession $session, string $content): void
    {
        $this->ensureRoom($session);
        $content = trim($content);
        $language = $this->languages->chatPromptFor($session->language);

        $history = $this->recent($session, ChatMessage::THREAD_SCENARIO, self::SCENARIO_HISTORY)
            ->map(fn (ChatMessage $message) => ['role' => $message->role, 'content' => $message->content])
            ->push(['role' => ChatMessage::ROLE_USER, 'content' => $content])
            ->all();

        if ($history[0]['role'] === ChatMessage::ROLE_ASSISTANT) {
            array_unshift($history, ['role' => ChatMessage::ROLE_USER, 'content' => self::SCENARIO_STARTS]);
        }

        $reply = $this->claude->reply(
            "You are {$session->partner_role} in a role-play with a learner of {$language['language']}, who plays {$session->user_role}."
                ." Setting: {$session->setting}\n{$language['chat']} {$this->levelGuide($session->level)}"
                .' Stay in character and answer in 1-2 short sentences in the target language only. Plain text, no translations, notes or stage directions.'
                .' If the learner writes English or makes mistakes, keep the scene going naturally; they can ask their tutor for help.',
            array_values($history),
            self::SCENARIO_MAX_TOKENS,
        );

        $this->storeTurn($session, ChatMessage::THREAD_SCENARIO, $content, $reply);
    }

    /**
     * The learner asks the tutor about the scenario or the language.
     *
     * @throws GenerationException with a user-friendly message
     */
    public function askTutor(ChatSession $session, string $content): void
    {
        $this->ensureRoom($session);
        $content = trim($content);
        $language = $this->languages->chatPromptFor($session->language);

        $transcript = $this->recent($session, ChatMessage::THREAD_SCENARIO, self::TUTOR_SCENARIO_CONTEXT)
            ->map(fn (ChatMessage $message) => ($message->role === ChatMessage::ROLE_USER ? 'Learner: ' : 'Partner: ').$message->content)
            ->implode("\n");

        $history = $this->recent($session, ChatMessage::THREAD_TUTOR, self::TUTOR_HISTORY)
            ->map(fn (ChatMessage $message) => ['role' => $message->role, 'content' => $message->content])
            ->push(['role' => ChatMessage::ROLE_USER, 'content' => $content])
            ->all();

        $reply = $this->claude->reply(
            "You are a friendly tutor helping a {$session->level} learner of {$language['language']} through a role-play."
                ."\nScenario: {$session->title}. {$session->setting}\nThe learner plays {$session->user_role}; the partner is {$session->partner_role}."
                ."\nRecent scenario messages:\n".($transcript ?: '(none yet)')
                ."\n\nAnswer in English, briefly (under about 120 words), in plain text with no markdown headings or tables."
                ." Give target-language examples this way: {$language['chat']}"
                .' When asked about a word, break it into its parts. Suggest what the learner could say next when that helps.',
            array_values($history),
            self::TUTOR_MAX_TOKENS,
        );

        $this->storeTurn($session, ChatMessage::THREAD_TUTOR, $content, $reply);
    }

    /**
     * One row per chat for the list, most recently active first.
     *
     * @return list<array<string, mixed>>
     */
    public function summaries(User $user): array
    {
        return array_values($user->chatSessions()->withCount('messages')->latest('updated_at')->get()
            ->map(fn (ChatSession $session) => [
                ...$this->summaryOf($session),
                'excerpt' => Str::limit($session->setting, 120),
                'message_count' => $session->messages_count,
            ])
            ->all());
    }

    /**
     * @return array<string, mixed>
     */
    public function details(ChatSession $session): array
    {
        $messages = $session->messages()->orderBy('id')->get()->groupBy('thread');
        $payload = fn (string $thread) => $messages->get($thread, collect())
            ->map(fn (ChatMessage $message) => $message->only('id', 'role', 'content'))
            ->values()
            ->all();

        return [
            ...$this->summaryOf($session),
            'setting' => $session->setting,
            'user_role' => $session->user_role,
            'partner_role' => $session->partner_role,
            'scenario' => $payload(ChatMessage::THREAD_SCENARIO),
            'tutor' => $payload(ChatMessage::THREAD_TUTOR),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function summaryOf(ChatSession $session): array
    {
        return [
            'id' => $session->id,
            'title' => $session->title,
            'language' => $session->language,
            'level' => $session->level,
            'updated_at' => $session->updated_at?->toIso8601String(),
        ];
    }

    private function scenarioPrompt(?string $topic, string $level): string
    {
        $situation = $topic === null
            ? 'Pick an everyday situation (a café, a taxi, the market, a neighbour, a shop...).'
            : "Situation: {$topic}";

        return "{$situation}\n{$this->levelGuide($level)}\n\n"
            .'Give a short English title, a one or two sentence English setting, the learner\'s role and the partner\'s role (a few English words each),'
            .' and the partner\'s opening line in the target language (one or two short sentences) that invites the learner to answer.';
    }

    private function levelGuide(string $level): string
    {
        return $level === 'beginner'
            ? 'Beginner: very short simple sentences and common everyday words.'
            : 'Intermediate: natural everyday speech with some variety, still clear.';
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{title: string, setting: string, user_role: string, partner_role: string, opening_line: string}
     */
    private function scenarioFrom(array $data): array
    {
        $scenario = [];
        foreach (['title', 'setting', 'user_role', 'partner_role', 'opening_line'] as $field) {
            $value = is_string($data[$field] ?? null) ? trim($data[$field]) : '';
            if ($value === '') {
                throw new GenerationException('The AI returned something unexpected. Try again.');
            }
            $scenario[$field] = $value;
        }

        return $scenario;
    }

    /**
     * Checked before calling Claude: a turn adds two messages.
     *
     * @throws GenerationException
     */
    private function ensureRoom(ChatSession $session): void
    {
        if ($session->messages()->count() + 2 > self::MAX_MESSAGES_PER_SESSION) {
            throw new GenerationException('This chat is full. Start a new one.');
        }
    }

    /**
     * The last $limit messages of a thread, oldest first.
     *
     * @return Collection<int, ChatMessage>
     */
    private function recent(ChatSession $session, string $thread, int $limit): Collection
    {
        return $session->messages()->where('thread', $thread)
            ->orderByDesc('id')->limit($limit)->get()
            ->reverse()->values()->toBase();
    }

    private function storeTurn(ChatSession $session, string $thread, string $content, string $reply): void
    {
        DB::transaction(function () use ($session, $thread, $content, $reply) {
            $session->messages()->create(['thread' => $thread, 'role' => ChatMessage::ROLE_USER, 'content' => $content]);
            $session->messages()->create(['thread' => $thread, 'role' => ChatMessage::ROLE_ASSISTANT, 'content' => $reply]);
            $session->touch();
        });
    }
}
