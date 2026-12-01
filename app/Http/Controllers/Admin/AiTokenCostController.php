<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAiTokenCostsRequest;
use App\Services\Ai\AiTokenCosts;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class AiTokenCostController extends Controller
{
    /**
     * Update how many tokens each AI feature deducts.
     */
    public function __invoke(UpdateAiTokenCostsRequest $request, AiTokenCosts $tokenCosts): RedirectResponse
    {
        $tokenCosts->save($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Potongan token disimpan.']);

        return back();
    }
}
