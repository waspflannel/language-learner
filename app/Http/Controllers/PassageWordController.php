<?php

namespace App\Http\Controllers;

use App\Models\Passage;
use App\Services\Reading\PassageLibrary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PassageWordController extends Controller
{
    public function store(Request $request, Passage $passage, PassageLibrary $library): RedirectResponse
    {
        abort_unless($passage->user_id === $request->user()->id, 404);

        $result = $library->addWord($passage, $request->validate(PassageLibrary::wordRules()));
        $card = $result['card'];

        Inertia::flash('toast', $result['created']
            ? ['type' => 'success', 'message' => "Added {$card->word} to {$card->deck->name}."]
            : ['type' => 'info', 'message' => "{$card->word} is already in {$card->deck->name}."]);

        return back();
    }
}
