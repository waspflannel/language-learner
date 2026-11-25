<?php

namespace App\Http\Controllers;

use App\Models\Passage;
use App\Services\Reading\PassageLibrary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PassageReadController extends Controller
{
    public function __invoke(Request $request, Passage $passage, PassageLibrary $library): RedirectResponse
    {
        abort_unless($passage->user_id === $request->user()->id, 404);

        $library->markRead($passage);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Marked as read.']);

        return back();
    }
}
