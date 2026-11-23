<?php

namespace App\Actions\Settings;

use App\Enums\SettingGroup;
use App\Repositories\SettingRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class UpdateSiteSettingsAction
{
    public const string DISK = 'public';

    public function __construct(private SettingRepository $settings) {}

    /**
     * Store validated values, replacing uploaded files and keeping secrets encrypted.
     *
     * @param  array<string, mixed>  $validated
     */
    public function handle(SettingGroup $group, array $validated): void
    {
        $current = $this->settings->group($group);
        $values = $validated;
        $obsoleteFiles = [];

        foreach ($group->fileFields() as $field) {
            $upload = $validated[$field] ?? null;
            $shouldRemove = (bool) ($validated["remove_{$field}"] ?? false);

            unset($values[$field], $values["remove_{$field}"]);

            if (! $upload instanceof UploadedFile && ! $shouldRemove) {
                continue;
            }

            $values[$field] = $upload instanceof UploadedFile ? $this->storeFile($upload) : null;

            if ($current[$field] !== null) {
                $obsoleteFiles[] = $current[$field];
            }
        }

        if ($group === SettingGroup::Ai) {
            $values = $this->withEncryptedApiKey($values);

            if (isset($values['assistant_daily_limit'])) {
                $values['assistant_daily_limit'] = (int) $values['assistant_daily_limit'];
            }
        }

        if ($group === SettingGroup::Content) {
            $values['languages'] = array_values($values['languages']);
            $values['words_per_minute'] = (int) $values['words_per_minute'];
            $values['summary_durations'] = $this->parseDurations($values['summary_durations']);
        }

        $this->settings->save($group, $values);

        Storage::disk(self::DISK)->delete($obsoleteFiles);
    }

    private function storeFile(UploadedFile $file): string
    {
        return $file->store('settings', self::DISK)
            ?: throw new RuntimeException('The uploaded setting file could not be stored.');
    }

    /**
     * A blank key keeps the stored one, so the form never has to display the secret.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function withEncryptedApiKey(array $values): array
    {
        $apiKey = $values['openai_api_key'] ?? null;
        $shouldRemove = (bool) ($values['remove_openai_api_key'] ?? false);

        unset($values['openai_api_key'], $values['remove_openai_api_key']);

        if (filled($apiKey)) {
            $values['openai_api_key'] = Crypt::encryptString($apiKey);
        } elseif ($shouldRemove) {
            $values['openai_api_key'] = null;
        }

        return $values;
    }

    /**
     * @return list<int>
     */
    private function parseDurations(string $durations): array
    {
        return collect(explode(',', $durations))
            ->map(fn (string $minutes): int => (int) trim($minutes))
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
