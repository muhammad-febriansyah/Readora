<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAiTokenCostsRequest;
use App\Services\Ai\AiTokenCosts;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AiTokenCostController extends Controller
{
    /**
     * Show how many tokens each AI feature deducts.
     */
    public function edit(AiTokenCosts $tokenCosts): Response
    {
        return Inertia::render('admin/ai-token-costs/edit', ['features' => $tokenCosts->features()]);
    }

    /**
     * Update how many tokens each AI feature deducts.
     */
    public function update(UpdateAiTokenCostsRequest $request, AiTokenCosts $tokenCosts): RedirectResponse
    {
        $tokenCosts->save($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Potongan token disimpan.']);

        return to_route('admin.ai-token-costs.edit');
    }
}
