<?php

namespace App\Repositories;

use App\Enums\SettingGroup;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SettingRepository
{
    public const string CACHE_KEY = 'site-settings';

    /**
     * Stored values of a group merged over its defaults.
     *
     * @return array<string, mixed>
     */
    public function group(SettingGroup $group): array
    {
        return [...$group->defaults(), ...($this->stored()[$group->value] ?? [])];
    }

    /**
     * Persist values for a group and refresh the cache.
     *
     * @param  array<string, mixed>  $values
     */
    public function save(SettingGroup $group, array $values): void
    {
        DB::transaction(function () use ($group, $values): void {
            foreach ($values as $key => $value) {
                Setting::query()->updateOrCreate(
                    ['group' => $group, 'key' => $key],
                    ['value' => $value],
                );
            }
        });

        Cache::memo()->forget(self::CACHE_KEY);
    }

    /**
     * Values for the admin form. Stored file paths become URLs and secrets never leave the server.
     *
     * @return array<string, mixed>
     */
    public function forAdmin(SettingGroup $group): array
    {
        $values = $this->group($group);

        foreach ($group->fileFields() as $field) {
            $values["{$field}_url"] = $this->fileUrl($values[$field]);
            unset($values[$field]);
        }

        if ($group === SettingGroup::Ai) {
            $apiKey = $this->openAiApiKey();

            $values['has_openai_api_key'] = $apiKey !== null;
            $values['openai_api_key_hint'] = $apiKey === null ? null : substr($apiKey, -4);
        }

        if ($group === SettingGroup::Content) {
            $values['summary_durations'] = implode(', ', $values['summary_durations']);
        }

        return $values;
    }

    /**
     * Branding shared with every page.
     *
     * @return array{name: string, logo_url: ?string, favicon_url: ?string}
     */
    public function branding(): array
    {
        $branding = $this->group(SettingGroup::Branding);

        return [
            'name' => (string) $this->group(SettingGroup::General)['site_name'],
            'logo_url' => $this->fileUrl($branding['logo']),
            'favicon_url' => $this->fileUrl($branding['favicon']),
        ];
    }

    /**
     * Whether AI voice can be generated. The OpenAI key in .env is the only switch.
     */
    public function isVoiceConfigured(): bool
    {
        return $this->openAiApiKey() !== null;
    }

    /**
     * Whether the Libbi assistant is available. The OpenAI key in .env is the only switch.
     */
    public function isAssistantConfigured(): bool
    {
        return $this->openAiApiKey() !== null;
    }

    /**
     * The OpenAI key from the environment (OPENAI_API_KEY), or null when it is not set.
     */
    public function openAiApiKey(): ?string
    {
        $apiKey = config('services.openai.key');

        return is_string($apiKey) && trim($apiKey) !== '' ? trim($apiKey) : null;
    }

    /**
     * Stored values by group. Memoized for the rest of the request so repeated reads skip the cache store.
     *
     * @return array<string, array<string, mixed>>
     */
    private function stored(): array
    {
        return Cache::memo()->rememberForever(self::CACHE_KEY, function (): array {
            $stored = [];

            foreach (Setting::query()->get(['group', 'key', 'value']) as $setting) {
                $stored[$setting->group->value][$setting->key] = $setting->value;
            }

            return $stored;
        });
    }

    private function fileUrl(?string $path): ?string
    {
        return $path === null ? null : Storage::disk('public')->url($path);
    }
}
