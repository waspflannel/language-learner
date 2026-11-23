<?php

namespace App\Mcp\Tools;

use App\Services\Review\ScriptStudyQueue;
use App\Services\Script\ScriptRegistry;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List the writing-system inventory for a language (letters, positional forms, vowel marks, and short practice words) plus the user\'s FSRS progress counts. Arabic is available now; other languages return an error until a script is added. Pass the deck language (e.g. "Levantine Arabic") or a registry key (levantine-arabic, msa).')]
class ListScript extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(Request $request, ScriptRegistry $scripts, ScriptStudyQueue $queue): Response
    {
        $data = $request->validate([
            'language' => ['required', 'string', 'max:255'],
        ]);

        [$script, $error] = $this->resolveScript($scripts, $data['language']);
        if ($error !== null) {
            return Response::error($error);
        }

        $reviews = $queue->reviewsByKey($this->user($request), $script['key']);

        $items = array_map(function (array $item) use ($reviews, $queue) {
            $review = $reviews->get($item['key']);

            return [
                'key' => $item['key'],
                'type' => $item['type'],
                'glyph' => $item['glyph'],
                'name' => $item['name'],
                'name_romanized' => $item['name_romanized'],
                'sound' => $item['sound'],
                'romanized' => $item['romanized'],
                'translation' => $item['translation'],
                'forms' => $item['forms'],
                'connects' => $item['connects'],
                'note' => $item['note'],
                'unlocked' => $queue->isUnlocked($item, $reviews),
                'state' => $review === null ? 'new' : strtolower($review->state->name),
                'due_at' => $review?->due_at?->toIso8601String(),
                'reps' => $review !== null ? $review->reps : 0,
            ];
        }, $script['items']);

        return Response::json([
            'language_key' => $script['key'],
            'name' => $script['name'],
            'counts' => $queue->counts($this->user($request), $script['key']),
            'items' => $items,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'language' => $schema->string()->description('Deck language label or registry key, e.g. "Levantine Arabic" or "msa".')->required(),
        ];
    }

    /**
     * @return array{0: ?array<string, mixed>, 1: ?string}
     */
    private function resolveScript(ScriptRegistry $scripts, string $language): array
    {
        $script = $scripts->forLanguage($language) ?? $scripts->forKey($language);

        if ($script === null) {
            return [null, "No letter quiz is available for '{$language}' yet. Arabic (Levantine or MSA) is supported."];
        }

        return [$script, null];
    }
}
