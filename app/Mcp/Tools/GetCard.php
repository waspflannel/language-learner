<?php

namespace App\Mcp\Tools;

use App\Services\Generation\LanguageRegistry;
use App\Services\Review\ReviewScheduler;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Get one card in full: fields, FSRS scheduling state, next intervals per rating, any generated AI sections (rendered text), and the section types that can be generated for it.')]
class GetCard extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(Request $request, LanguageRegistry $registry, ReviewScheduler $scheduler): Response
    {
        $data = $request->validate(['card_id' => ['required', 'integer']]);

        $card = $this->findCard($request, $data['card_id']);

        if (! $card) {
            return Response::error("Card {$data['card_id']} not found.");
        }

        return Response::json($this->cardData($card) + [
            'deck' => ['id' => $card->deck->id, 'name' => $card->deck->name, 'language' => $card->deck->language],
            'stability' => $card->stability,
            'difficulty' => $card->difficulty,
            'last_reviewed_at' => $card->last_reviewed_at?->toIso8601String(),
            'intervals' => $scheduler->previewIntervals($card),
            'sections' => $card->sections()->get()->mapWithKeys(fn ($s) => [$s->type => $s->rendered])->all(),
            'available_section_types' => $registry->sectionTypesFor($card),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'card_id' => $schema->integer()->description('Card ID.')->required(),
        ];
    }
}
