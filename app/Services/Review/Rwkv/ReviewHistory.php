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
            return $this->wordItem($item->uuid, $item->deck->uuid, $item->deck->language);
        }

        // An unsaved curriculum item already knows the uuid its row will get.
        return $this->letterItem($item->uuid ?? $item->newSyncUuid(), $item->language_key, $item->item_key);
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
            'key' => $this->eventKey($this->itemFor($item)['card'], $answeredAt->getTimestamp()),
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
        // Ties within the newest second are broken by item uuid, which SQL can't order the same way: load them all.
        $candidates = [
            ...$this->wordLogs($user)->where('reviewed_at', $this->wordLogs($user)->max('reviewed_at'))->get()->map($this->wordEvent(...))->all(),
            ...$this->letterLogs($user)->where('reviewed_at', $this->letterLogs($user)->max('reviewed_at'))->get()->map($this->letterEvent(...))->all(),
        ];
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
    private function wordItem(string $cardUuid, string $deckUuid, string $language): array
    {
        // Keyed by uuid, not local id, so a history merged on origin from several devices replays the same items.
        return [
            'card' => "w{$cardUuid}",
            // A vocabulary card has no sibling cards, so it is its own note.
            'note' => "w{$cardUuid}",
            'deck' => "deck:{$deckUuid}",
            'preset' => "language:{$language}",
        ];
    }

    /**
     * @return RwkvItem
     */
    private function letterItem(string $scriptReviewUuid, string $languageKey, string $itemKey): array
    {
        return [
            'card' => "s{$scriptReviewUuid}",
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
     * Sort tuple: answer time, then words before letters, then item key.
     *
     * @param  RwkvEvent  $event
     * @return array{int, int, string}
     */
    private function replayPosition(array $event): array
    {
        $kind = $event['key'][0];

        return [$event['at'], self::KIND_ORDER[$kind], $event['item']['card']];
    }

    private function eventKey(string $itemKey, int $answeredAt): string
    {
        return "{$itemKey}@{$answeredAt}";
    }

    /**
     * @return RwkvEvent
     */
    private function wordEvent(ReviewLog $log): array
    {
        $answeredAt = CarbonImmutable::instance($log->reviewed_at);

        $item = $this->wordItem($log->card->uuid, $log->card->deck->uuid, $log->card->deck->language);

        return [
            'key' => $this->eventKey($item['card'], $answeredAt->getTimestamp()),
            'at' => $answeredAt->getTimestamp(),
            'day' => $this->dayNumber($answeredAt),
            'item' => $item,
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

        $review = $log->scriptReview;
        $item = $this->letterItem($review->uuid, $review->language_key, $review->item_key);

        return [
            'key' => $this->eventKey($item['card'], $answeredAt->getTimestamp()),
            'at' => $answeredAt->getTimestamp(),
            'day' => $this->dayNumber($answeredAt),
            'item' => $item,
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
