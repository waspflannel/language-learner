<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\SpendCreditsRequest;
use App\Models\User;
use App\Services\Credits\CreditLedger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CreditsController extends Controller
{
    public function __construct(private CreditLedger $ledger) {}

    public function show(Request $request): JsonResponse
    {
        return $this->summary($request->user());
    }

    public function spend(SpendCreditsRequest $request): JsonResponse
    {
        $this->ledger->spend($request->user(), $request->validated('description'), (float) $request->validated('amount'));

        return $this->summary($request->user(), 201);
    }

    private function summary(User $user, int $status = 200): JsonResponse
    {
        return response()->json(['data' => [
            'balance' => $this->ledger->balance($user),
            'earnings' => $this->ledger->recentEarnings($user),
            'purchases' => $this->ledger->purchases($user),
        ]], $status);
    }
}
