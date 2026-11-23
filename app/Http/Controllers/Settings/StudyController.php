<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\Review\ReviewScheduler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudyController extends Controller
{
    /**
     * Desired retention plus whether the RWKV scheduler is reachable.
     */
    public function edit(Request $request, ReviewScheduler $scheduler): Response
    {
        return Inertia::render('settings/study', [
            'desiredRetention' => $request->user()->desired_retention,
            'scheduling' => $scheduler->catchUp($request->user()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'desired_retention' => ['required', 'numeric', 'between:0.75,0.97'],
        ]);

        $request->user()->forceFill(['desired_retention' => (float) $validated['desired_retention']])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Study settings updated.')]);

        return to_route('study.edit');
    }
}
