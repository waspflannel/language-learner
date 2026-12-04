<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\SpendCreditsRequest;
use App\Services\Credits\CreditLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CreditsController extends Controller
{
    /**
     * Balance, the spend box, purchase history and the latest earnings.
     */
    public function edit(Request $request, CreditLedger $ledger): Response
    {
        return Inertia::render('settings/credits', [
            'balance' => $ledger->balance($request->user()),
            'purchases' => $ledger->purchases($request->user()),
            'earnings' => $ledger->recentEarnings($request->user()),
        ]);
    }

    public function store(SpendCreditsRequest $request, CreditLedger $ledger): RedirectResponse
    {
        $validated = $request->validated();

        $ledger->spend($request->user(), trim($validated['description']), (float) $validated['amount']);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Purchase recorded. Enjoy it!']);

        return to_route('credits.edit');
    }
}
