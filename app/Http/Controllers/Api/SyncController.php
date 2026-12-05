<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Sync\OriginSync;
use App\Services\Sync\SyncRecords;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SyncController extends Controller
{
    public function status(Request $request, OriginSync $sync): JsonResponse
    {
        return response()->json($sync->status($this->cursor($request)));
    }

    public function pull(Request $request, OriginSync $sync): JsonResponse
    {
        return response()->json($sync->pull($this->cursor($request)));
    }

    public function push(Request $request, OriginSync $sync, SyncRecords $records): JsonResponse
    {
        $validated = $request->validate([
            'changes' => ['present', 'array'],
            'changes.*.table' => ['required', 'string', Rule::in($records->tables())],
            'changes.*.uuid' => ['required', 'string', 'max:36'],
            'changes.*.base_version' => ['required', 'integer', 'min:0'],
            'changes.*.deleted' => ['required', 'boolean'],
            'changes.*.data' => ['present', 'array'],
        ]);

        $result = $sync->push(array_values(array_map(fn (array $change) => [
            'table' => (string) $change['table'],
            'uuid' => (string) $change['uuid'],
            'base_version' => (int) $change['base_version'],
            'deleted' => (bool) $change['deleted'],
            'data' => (array) $change['data'],
        ], $validated['changes'])));

        return response()->json($result, isset($result['conflicts']) ? 409 : 200);
    }

    private function cursor(Request $request): int
    {
        return (int) $request->validate(['cursor' => ['nullable', 'integer', 'min:0']])['cursor'];
    }
}
