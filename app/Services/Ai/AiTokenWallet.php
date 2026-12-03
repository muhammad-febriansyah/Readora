<?php

namespace App\Services\Ai;

use App\Enums\AiFeature;
use App\Enums\AiTokenTransactionType;
use App\Models\AiTokenTransaction;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * A member's AI token balance. Every change is written to the ledger in the same transaction.
 */
class AiTokenWallet
{
    /**
     * Tries when the database reports a deadlock.
     */
    private const int ATTEMPTS = 3;

    public function balance(int $userId): int
    {
        return (int) DB::table('ai_token_balances')->where('user_id', $userId)->value('balance');
    }

    /**
     * Add the tokens of a paid top-up order, once per order.
     */
    public function creditPurchase(Order $order): void
    {
        if ($order->user_id === null || $order->ai_tokens === null) {
            return;
        }

        $key = "purchase:{$order->id}";

        if (AiTokenTransaction::query()->where('idempotency_key', $key)->exists()) {
            return;
        }

        $this->change($order->user_id, $order->ai_tokens, AiTokenTransactionType::Purchase, order: $order, idempotencyKey: $key);
    }

    /**
     * Take tokens for using a feature. Returns null when the balance is too low.
     */
    public function spend(User $user, AiFeature $feature, int $tokens): ?AiTokenTransaction
    {
        return $this->change($user->id, -$tokens, AiTokenTransactionType::Usage, $feature);
    }

    /**
     * Give back the tokens of a use that did not succeed.
     */
    public function giveBack(AiTokenTransaction $usage): void
    {
        $this->change($usage->user_id, -$usage->amount, AiTokenTransactionType::UsageReturn, $usage->feature);
    }

    /**
     * Set aside the tokens of a top-up order while its refund is decided. Returns false when some were already used.
     */
    public function holdForRefund(Order $order): bool
    {
        if ($order->user_id === null || $order->ai_tokens === null) {
            return false;
        }

        return $this->change($order->user_id, -$order->ai_tokens, AiTokenTransactionType::RefundHold, order: $order) !== null;
    }

    /**
     * Return the tokens set aside for a refund that was rejected.
     */
    public function releaseRefundHold(Order $order): void
    {
        if ($order->user_id === null || $order->ai_tokens === null) {
            return;
        }

        $this->change($order->user_id, $order->ai_tokens, AiTokenTransactionType::RefundRelease, order: $order);
    }

    /**
     * Change the balance and record it. The conditional update locks the row and never lets the balance go below zero.
     */
    private function change(int $userId, int $amount, AiTokenTransactionType $type, ?AiFeature $feature = null, ?Order $order = null, ?string $idempotencyKey = null): ?AiTokenTransaction
    {
        return DB::transaction(function () use ($userId, $amount, $type, $feature, $order, $idempotencyKey): ?AiTokenTransaction {
            if (! $this->applyChange($userId, $amount)) {
                return null;
            }

            return AiTokenTransaction::query()->create([
                'user_id' => $userId,
                'order_id' => $order?->id,
                'type' => $type,
                'feature' => $feature,
                'amount' => $amount,
                'balance_after' => $this->balance($userId),
                'idempotency_key' => $idempotencyKey,
            ]);
        }, attempts: self::ATTEMPTS);
    }

    /**
     * The update runs before any insert: inserting first takes a shared lock that deadlocks concurrent updates.
     */
    private function applyChange(int $userId, int $amount): bool
    {
        $update = fn (): bool => DB::table('ai_token_balances')
            ->where('user_id', $userId)
            ->when($amount < 0, fn ($query) => $query->where('balance', '>=', -$amount))
            ->increment('balance', $amount, ['updated_at' => now()]) === 1;

        if ($update()) {
            return true;
        }

        if ($amount < 0) {
            return false;
        }

        DB::table('ai_token_balances')->insertOrIgnore(['user_id' => $userId, 'balance' => 0, 'updated_at' => now()]);

        return $update();
    }
}
