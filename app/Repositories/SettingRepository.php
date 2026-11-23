<?php

namespace App\Repositories;

use App\Enums\SettingGroup;
use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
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

        Cache::forget(self::CACHE_KEY);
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

            $values['has_openai_api_key'] = filled($values['openai_api_key']);
            $values['openai_api_key_hint'] = $apiKey === null ? null : substr($apiKey, -4);
            unset($values['openai_api_key']);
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
     * Whether AI voice generation is switched on and has a usable API key.
     */
    public function isVoiceConfigured(): bool
    {
        return $this->group(SettingGroup::Ai)['voice_enabled'] && $this->openAiApiKey() !== null;
    }

    /**
     * Whether the Libbi assistant is switched on and has a usable API key.
     */
    public function isAssistantConfigured(): bool
    {
        return $this->group(SettingGroup::Ai)['assistant_enabled'] && $this->openAiApiKey() !== null;
    }

    /**
     * The decrypted OpenAI key, or null when none is stored or it can no longer be decrypted.
     */
    public function openAiApiKey(): ?string
    {
        $encryptedKey = $this->group(SettingGroup::Ai)['openai_api_key'];

        if (blank($encryptedKey)) {
            return null;
        }

        try {
            return Crypt::decryptString($encryptedKey);
        } catch (DecryptException) {
            return null;
        }
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function stored(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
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
