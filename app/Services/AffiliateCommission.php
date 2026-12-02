<?php

namespace App\Services;

use App\Enums\SettingGroup;
use App\Models\Affiliate;
use App\Repositories\SettingRepository;

/**
 * The commission percentage new affiliates start with, and setting it for every affiliate at once.
 */
class AffiliateCommission
{
    public const int DEFAULT_PERCENT = 10;

    public const int MIN_PERCENT = 1;

    public const int MAX_PERCENT = 50;

    private const string SETTING_KEY = 'affiliate_commission_percent';

    public function __construct(private SettingRepository $settings) {}

    /**
     * The percentage a new affiliate gets.
     */
    public function default(): int
    {
        return (int) ($this->settings->group(SettingGroup::General)[self::SETTING_KEY] ?? self::DEFAULT_PERCENT);
    }

    /**
     * Use the percentage for new affiliates and every existing one. Commissions already earned keep their amount.
     *
     * @return int How many affiliates changed.
     */
    public function applyToAll(int $percent): int
    {
        $this->settings->save(SettingGroup::General, [self::SETTING_KEY => $percent]);

        return Affiliate::query()->where('commission_percent', '!=', $percent)->update(['commission_percent' => $percent]);
    }
}
