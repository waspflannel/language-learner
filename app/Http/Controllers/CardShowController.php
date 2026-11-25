<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Services\Generation\LanguageRegistry;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CardShowController extends Controller
{
    public function __invoke(Request $request, Card $card, LanguageRegistry $registry): Response
    {
        abort_unless($card->deck->user_id === $request->user()->id, 404);

        $sectionTypes = collect($registry->sectionTypesFor($card))
            ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
            ->values();

        return Inertia::render('cards/show', [
            'card' => $card,
            'deck' => $card->deck,
            'sections' => $card->sections()->oldest()->get(),
            'sectionTypes' => $sectionTypes,
            'aiEnabled' => filled(config('services.anthropic.key')),
        ]);
    }
}
