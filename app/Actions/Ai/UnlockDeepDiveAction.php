<?php

namespace App\Actions\Ai;

use App\Enums\AiFeature;
use App\Models\DeepDiveReport;
use App\Models\User;
use App\Services\Ai\AiTokenCosts;
use App\Services\Ai\AiTokenWallet;
use App\Services\Ai\InsufficientAiTokensException;
use Illuminate\Support\Facades\DB;

class UnlockDeepDiveAction
{
    public function __construct(
        private AiTokenCosts $tokenCosts,
        private AiTokenWallet $wallet,
    ) {}

    /**
     * Whether the member may read the report without paying tokens.
     */
    public function isOpen(User $user, DeepDiveReport $report): bool
    {
        return $user->isAdmin()
            || $this->tokenCosts->for(AiFeature::DeepDive) === 0
            || DB::table('deep_dive_unlocks')->where('user_id', $user->id)->where('deep_dive_report_id', $report->id)->exists();
    }

    /**
     * Pay once to read a report. Unlocking again costs nothing.
     *
     * @throws InsufficientAiTokensException
     */
    public function handle(User $user, DeepDiveReport $report): void
    {
        $cost = $this->tokenCosts->for(AiFeature::DeepDive);

        DB::transaction(function () use ($user, $report, $cost): void {
            $isNew = DB::table('deep_dive_unlocks')->insertOrIgnore([
                'user_id' => $user->id,
                'deep_dive_report_id' => $report->id,
                'created_at' => now(),
            ]) === 1;

            if ($isNew && $cost > 0 && $this->wallet->spend($user, AiFeature::DeepDive, $cost) === null) {
                throw new InsufficientAiTokensException($cost);
            }
        }, attempts: 3);
    }
}
