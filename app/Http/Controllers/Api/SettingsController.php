<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StudySettingsRequest;
use App\Services\Review\ReviewScheduler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    /**
     * Desired retention plus whether the RWKV scheduler is reachable.
     */
    public function show(Request $request, ReviewScheduler $scheduler): JsonResponse
    {
        return response()->json(['data' => [
            'desired_retention' => $request->user()->desired_retention,
            'scheduling' => $scheduler->catchUp($request->user()),
        ]]);
    }

    public function update(StudySettingsRequest $request, ReviewScheduler $scheduler): JsonResponse
    {
        $request->user()->forceFill(['desired_retention' => (float) $request->validated('desired_retention')])->save();

        return $this->show($request, $scheduler);
    }
}
