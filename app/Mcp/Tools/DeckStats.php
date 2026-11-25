<?php

namespace App\Mcp\Tools;

use App\Enums\CardState;
use App\Models\ReviewLog;
use App\Services\Review\StudyQueue;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Statistics for a deck: total cards, card counts by scheduling state, cards due now, and number of reviews today and in the last 7 days.')]
class DeckStats extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(Request $request, StudyQueue $queue): Response
    {
        $data = $request->validate(['deck_id' => ['required', 'integer']]);

        $deck = $this->findDeck($request, $data['deck_id']);

        if (! $deck) {
            return Response::error("Deck {$data['deck_id']} not found.");
        }

        $byState = $deck->cards()->toBase()->selectRaw('state, count(*) as total')->groupBy('state')->pluck('total', 'state');
        $logs = fn () => ReviewLog::whereHas('card', fn ($q) => $q->where('deck_id', $deck->id));

        return Response::json([
            'deck' => ['id' => $deck->id, 'name' => $deck->name, 'language' => $deck->language],
            'total_cards' => (int) $byState->sum(),
            'by_state' => collect(CardState::cases())
                ->mapWithKeys(fn (CardState $state) => [strtolower($state->name) => (int) ($byState[$state->value] ?? 0)])
                ->all(),
            'due_now' => $queue->counts($deck),
            'reviews_today' => $logs()->where('reviewed_at', '>=', now()->startOfDay())->count(),
            'reviews_last_7_days' => $logs()->where('reviewed_at', '>=', now()->subDays(7))->count(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'deck_id' => $schema->integer()->description('Deck ID.')->required(),
        ];
    }
}
