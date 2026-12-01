<?php

namespace App\Services\Ai;

use App\Enums\AiFeature;
use App\Enums\SettingGroup;
use App\Models\AiTokenTransaction;
use App\Models\User;
use App\Repositories\SettingRepository;
use Illuminate\Support\Facades\DB;

class AssistantQuota
{
    public function __construct(
        private SettingRepository $settings,
        private AiTokenCosts $tokenCosts,
        private AiTokenWallet $wallet,
    ) {}

    public function dailyLimit(): int
    {
        return (int) $this->settings->group(SettingGroup::Ai)['assistant_daily_limit'];
    }

    public function today(): string
    {
        return now((string) config('readora.default_timezone'))->toDateString();
    }

    public function remaining(User $user): int
    {
        $used = (int) DB::table('ai_daily_usages')
            ->where('user_id', $user->id)
            ->where('usage_date', $this->today())
            ->value('messages_count');

        return max(0, $this->dailyLimit() - $used);
    }

    /**
     * Pay for one message: the free daily quota first, then tokens. A cost of zero means messages cannot be bought.
     *
     * @return AiTokenTransaction|null The tokens taken, or null when the daily quota paid for it.
     *
     * @throws InsufficientAiTokensException
     */
    public function charge(User $user, string $date): ?AiTokenTransaction
    {
        if ($this->reserve($user, $date)) {
            return null;
        }

        $cost = $this->tokenCosts->for(AiFeature::AssistantMessage);
        $usage = $cost > 0 ? $this->wallet->spend($user, AiFeature::AssistantMessage, $cost) : null;

        return $usage ?? throw new InsufficientAiTokensException($cost);
    }

    /**
     * Undo a charge when the AI could not answer.
     */
    public function undo(User $user, string $date, ?AiTokenTransaction $usage): void
    {
        if ($usage === null) {
            $this->release($user, $date);
        } else {
            $this->wallet->giveBack($usage);
        }
    }

    /**
     * Atomically take one message from the day's quota.
     */
    private function reserve(User $user, string $date): bool
    {
        DB::table('ai_daily_usages')->insertOrIgnore([
            'user_id' => $user->id,
            'usage_date' => $date,
            'messages_count' => 0,
        ]);

        return DB::table('ai_daily_usages')
            ->where('user_id', $user->id)
            ->where('usage_date', $date)
            ->where('messages_count', '<', $this->dailyLimit())
            ->increment('messages_count') === 1;
    }

    /**
     * Give a message back when the AI could not answer it.
     */
    private function release(User $user, string $date): void
    {
        DB::table('ai_daily_usages')
            ->where('user_id', $user->id)
            ->where('usage_date', $date)
            ->where('messages_count', '>', 0)
            ->decrement('messages_count');
    }
}
