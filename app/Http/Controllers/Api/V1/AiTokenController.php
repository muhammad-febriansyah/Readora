<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AiTokenTransaction;
use App\Services\Ai\AiTokenCosts;
use App\Services\Ai\AiTokenWallet;
use App\Services\Ai\AssistantQuota;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiTokenController extends Controller
{
    /**
     * The member's token balance, today's free messages, and the history, newest first.
     */
    public function __invoke(Request $request, AiTokenWallet $wallet, AiTokenCosts $tokenCosts, AssistantQuota $quota): JsonResponse
    {
        $transactions = AiTokenTransaction::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->paginate(20);

        return response()->json([
            'data' => [
                'balance' => $wallet->balance($request->user()->id),
                'token_costs' => $tokenCosts->all(),
                'daily_limit' => $quota->dailyLimit(),
                'remaining_today' => $quota->remaining($request->user()),
                'transactions' => $transactions->getCollection()->map(fn (AiTokenTransaction $transaction): array => [
                    'id' => $transaction->id,
                    'type' => $transaction->type->value,
                    'feature' => $transaction->feature?->value,
                    'order_id' => $transaction->order_id,
                    'amount' => $transaction->amount,
                    'balance_after' => $transaction->balance_after,
                    'created_at' => $transaction->created_at?->toIso8601String(),
                ])->values(),
            ],
            'meta' => ['current_page' => $transactions->currentPage(), 'last_page' => $transactions->lastPage(), 'total' => $transactions->total()],
        ]);
    }
}
