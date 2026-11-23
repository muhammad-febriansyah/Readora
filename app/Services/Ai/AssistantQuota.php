<?php

namespace App\Services\Ai;

use App\Enums\SettingGroup;
use App\Models\User;
use App\Repositories\SettingRepository;
use Illuminate\Support\Facades\DB;

class AssistantQuota
{
    public function __construct(private SettingRepository $settings) {}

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
     * Atomically take one message from the day's quota.
     */
    public function reserve(User $user, string $date): bool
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
    public function release(User $user, string $date): void
    {
        DB::table('ai_daily_usages')
            ->where('user_id', $user->id)
            ->where('usage_date', $date)
            ->where('messages_count', '>', 0)
            ->decrement('messages_count');
    }
}
