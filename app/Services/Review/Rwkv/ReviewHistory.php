<?php

namespace App\Services\Review\Rwkv;

use App\Enums\Rating;
use App\Models\Card;
use App\Models\ReviewLog;
use App\Models\ScriptReview;
use App\Models\ScriptReviewLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Turns a user's word and letter reviews into the one ordered event stream the RWKV model reads.
 *
 * The model sees every review a user makes, across decks and the letter quiz, as a single history. Each item
 * maps onto the model's streams: card (the item), note (items that are really the same thing), deck and preset
 * (a group of decks that share settings).
 *
 * @phpstan-type RwkvItem array{card: string, note: string, deck: string, preset: string}
 * @phpstan-type RwkvEvent array{key: string, at: int, day: int, item: RwkvItem, rating: int, duration_ms: int|null}
 */
class ReviewHistory
{
    /** Anki starts a new study day at 4 AM, so a late-night session still counts as the same day. */
    private const DAY_STARTS_AT_HOUR = 4;

    /** Words come before letters when both were answered in the same second. */
    private const KIND_ORDER = ['w' => 0, 's' => 1];

    /**
     * @return RwkvItem
     */
    public function itemFor(Card|ScriptReview $item): array
    {
        if ($item instanceof Card) {
            return $this->wordItem($item->id, $item->deck_id, $item->deck->language);
        }

        return $this->letterItem($item->exists ? $item->id : null, $item->language_key, $item->item_key);
    }

    public function ownerOf(Card|ScriptReview $item): User
    {
        return $item instanceof Card ? $item->deck->user : $item->user;
    }

    /**
     * The event for an answer that is about to be recorded.
     *
     * @return RwkvEvent
     */
    public function eventFor(Card|ScriptReview $item, Rating $rating, CarbonImmutable $answeredAt, ?int $durationMs): array
    {
        return [
            'key' => $this->eventKey($item instanceof Card ? 'w' : 's', $item->id, $answeredAt->getTimestamp()),
            'at' => $answeredAt->getTimestamp(),
            'day' => $this->dayNumber($answeredAt),
            'item' => $this->itemFor($item),
            'rating' => $rating->value,
            'duration_ms' => $durationMs,
        ];
    }

    /**
     * Study-day number in the app timezone, counted from the Unix epoch.
     */
    public function dayNumber(CarbonInterface $moment): int
    {
        $local = CarbonImmutable::instance($moment)->setTimezone(config('app.timezone'));

        return intdiv($local->getTimestamp() + $local->getOffset() - self::DAY_STARTS_AT_HOUR * 3600, 86400);
    }

    /**
     * Key of the newest event in the user's history, or null when they have never reviewed anything.
     * The sidecar compares it with the last event it applied to decide whether it needs a replay.
     */
    public function cursor(User $user): ?string
    {
        $latestWord = $this->wordLogs($user)->orderByDesc('reviewed_at')->orderByDesc('card_id')->first();
        $latestLetter = $this->letterLogs($user)->orderByDesc('reviewed_at')->orderByDesc('script_review_id')->first();

        $candidates = array_filter([
            $latestWord === null ? null : $this->wordEvent($latestWord),
            $latestLetter === null ? null : $this->letterEvent($latestLetter),
        ]);
        if ($candidates === []) {
            return null;
        }

        usort($candidates, $this->replayOrder(...));

        return end($candidates)['key'];
    }

    /**
     * The user's whole history in replay order.
     *
     * @return list<RwkvEvent>
     */
    public function events(User $user): array
    {
        $events = [
            ...$this->wordLogs($user)->get()->map($this->wordEvent(...))->all(),
            ...$this->letterLogs($user)->get()->map($this->letterEvent(...))->all(),
        ];

        usort($events, $this->replayOrder(...));

        return $events;
    }

    /**
     * @return RwkvItem
     */
    private function wordItem(int $cardId, int $deckId, string $language): array
    {
        return [
            'card' => "w{$cardId}",
            // A vocabulary card has no sibling cards, so it is its own note.
            'note' => "w{$cardId}",
            'deck' => "deck:{$deckId}",
            'preset' => "language:{$language}",
        ];
    }

    /**
     * @return RwkvItem
     */
    private function letterItem(?int $scriptReviewId, string $languageKey, string $itemKey): array
    {
        return [
            // A curriculum item listed before it has a progress row still needs a key the model has never seen.
            'card' => $scriptReviewId === null ? "s-new:{$languageKey}:{$itemKey}" : "s{$scriptReviewId}",
            'note' => $this->letterNote($languageKey, $itemKey),
            'deck' => "script:{$languageKey}",
            'preset' => 'script',
        ];
    }

    /**
     * Naming a letter (letter:ba) and an older shape drill (letter-forms:ba) test the same letter, so they share a
     * note the way sibling cards do in Anki. Historical mark and practice-word logs, if any, stand alone.
     */
    private function letterNote(string $languageKey, string $itemKey): string
    {
        [$type, $name] = array_pad(explode(':', $itemKey, 2), 2, '');

        return in_array($type, ['letter', 'letter-forms'], true)
            ? "{$languageKey}:letter:{$name}"
            : "{$languageKey}:{$itemKey}";
    }

    /**
     * @param  RwkvEvent  $first
     * @param  RwkvEvent  $second
     */
    private function replayOrder(array $first, array $second): int
    {
        return $this->replayPosition($first) <=> $this->replayPosition($second);
    }

    /**
     * Sort tuple: answer time, then words before letters, then item id. cursor() orders its queries the same way.
     *
     * @param  RwkvEvent  $event
     * @return array{int, int, int}
     */
    private function replayPosition(array $event): array
    {
        $kind = $event['key'][0];

        return [$event['at'], self::KIND_ORDER[$kind], (int) substr($event['key'], 1)];
    }

    private function eventKey(string $kind, int $itemId, int $answeredAt): string
    {
        return "{$kind}{$itemId}@{$answeredAt}";
    }

    /**
     * @return RwkvEvent
     */
    private function wordEvent(ReviewLog $log): array
    {
        $answeredAt = CarbonImmutable::instance($log->reviewed_at);

        return [
            'key' => $this->eventKey('w', $log->card_id, $answeredAt->getTimestamp()),
            'at' => $answeredAt->getTimestamp(),
            'day' => $this->dayNumber($answeredAt),
            'item' => $this->wordItem($log->card_id, $log->card->deck_id, $log->card->deck->language),
            'rating' => $log->rating->value,
            'duration_ms' => $log->duration_ms,
        ];
    }

    /**
     * @return RwkvEvent
     */
    private function letterEvent(ScriptReviewLog $log): array
    {
        $answeredAt = CarbonImmutable::instance($log->reviewed_at);

        return [
            'key' => $this->eventKey('s', $log->script_review_id, $answeredAt->getTimestamp()),
            'at' => $answeredAt->getTimestamp(),
            'day' => $this->dayNumber($answeredAt),
            'item' => $this->letterItem($log->script_review_id, $log->scriptReview->language_key, $log->scriptReview->item_key),
            'rating' => $log->rating->value,
            'duration_ms' => $log->duration_ms,
        ];
    }

    /**
     * @return Builder<ReviewLog>
     */
    private function wordLogs(User $user): Builder
    {
        return ReviewLog::query()
            ->whereHas('card.deck', fn (Builder $query) => $query->where('user_id', $user->id))
            ->with('card.deck');
    }

    /**
     * @return Builder<ScriptReviewLog>
     */
    private function letterLogs(User $user): Builder
    {
        return ScriptReviewLog::query()
            ->whereHas('scriptReview', fn (Builder $query) => $query->where('user_id', $user->id))
            ->with('scriptReview');
    }
}
