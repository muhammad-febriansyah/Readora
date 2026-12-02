<?php

namespace App\Services\Ai;

use App\Enums\AiFeature;
use App\Enums\SettingGroup;
use App\Repositories\SettingRepository;

/**
 * How many tokens each AI feature deducts. Zero means the feature is free.
 */
class AiTokenCosts
{
    private const string SETTING_KEY = 'token_costs';

    public function __construct(private SettingRepository $settings) {}

    /**
     * Token cost of every feature, keyed by the feature's value.
     *
     * @return array<string, int>
     */
    public function all(): array
    {
        $stored = (array) ($this->settings->group(SettingGroup::Ai)[self::SETTING_KEY] ?? []);
        $costs = [];

        foreach (AiFeature::charged() as $feature) {
            $costs[$feature->value] = (int) ($stored[$feature->value] ?? $feature->defaultTokenCost());
        }

        return $costs;
    }

    public function for(AiFeature $feature): int
    {
        return $this->all()[$feature->value];
    }

    /**
     * Every feature with its cost, for the admin pages.
     *
     * @return list<array{key: string, label: string, description: string, cost: int}>
     */
    public function features(): array
    {
        $costs = $this->all();

        return array_map(fn (AiFeature $feature): array => [
            'key' => $feature->value,
            'label' => $feature->label(),
            'description' => $feature->description(),
            'cost' => $costs[$feature->value],
        ], AiFeature::charged());
    }

    /**
     * @param  array<string, int|string>  $costs
     */
    public function save(array $costs): void
    {
        $this->settings->save(SettingGroup::Ai, [self::SETTING_KEY => array_map(intval(...), $costs)]);
    }
}
