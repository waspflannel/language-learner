<?php

namespace App\Http\Controllers;

use App\Exceptions\GenerationException;
use App\Models\Passage;
use App\Services\Generation\PassageGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PassageGlossController extends Controller
{
    public function __invoke(Request $request, Passage $passage, PassageGenerator $generator): RedirectResponse
    {
        abort_unless($passage->user_id === $request->user()->id, 404);

        try {
            $generator->gloss($passage);
        } catch (GenerationException $e) {
            return back()->withErrors(['generation' => $e->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Every word now has a meaning.']);

        return back();
    }
}
