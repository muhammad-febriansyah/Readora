<?php

namespace App\Repositories;

use App\Enums\AudioStatus;
use App\Enums\SettingGroup;
use App\Models\SummaryAudio;
use Illuminate\Database\Eloquent\Builder;

class AdminNotificationRepository
{
    private const int LIMIT = 30;

    public function __construct(private readonly SettingRepository $settings) {}

    /**
     * Count everything that currently needs an admin's attention.
     */
    public function count(): int
    {
        return $this->audioAlerts()->count() + ($this->settings->isVoiceConfigured() ? 0 : 1);
    }

    /**
     * @return list<array{key: string, type: string, title: string, description: string, url: string, occurred_at: ?string}>
     */
    public function latest(): array
    {
        $notifications = [];

        if (! $this->settings->isVoiceConfigured()) {
            $notifications[] = [
                'key' => 'voice-setup',
                'type' => 'setup',
                'title' => 'Voice AI belum siap',
                'description' => 'Isi API key OpenAI dan aktifkan voice.',
                'url' => route('admin.settings.edit', SettingGroup::Ai, false),
                'occurred_at' => null,
            ];
        }

        $audioAlerts = $this->audioAlerts()
            ->with([
                'translation:id,summary_id,locale',
                'translation.summary:id,book_id,duration_minutes',
                'translation.summary.book:id,title',
            ])
            ->latest('updated_at')
            ->latest('id')
            ->limit(self::LIMIT)
            ->get(['id', 'summary_translation_id', 'status', 'updated_at']);

        foreach ($audioAlerts as $audio) {
            $translation = $audio->translation;
            $summary = $translation->summary;
            $hasFailed = $audio->status === AudioStatus::Failed;

            $notifications[] = [
                'key' => "voice-{$audio->id}",
                'type' => $hasFailed ? 'voice_failed' : 'voice_stale',
                'title' => $summary->book->title,
                'description' => sprintf(
                    '%s: ringkasan %d menit, %s',
                    $hasFailed ? 'Voice gagal dibuat' : 'Voice perlu dibuat ulang',
                    $summary->duration_minutes,
                    $translation->locale->label(),
                ),
                'url' => route('admin.books.summaries.translations.edit', [$summary->book, $summary, $translation->locale], false),
                'occurred_at' => $audio->updated_at?->toIso8601String(),
            ];
        }

        return $notifications;
    }

    /**
     * @return Builder<SummaryAudio>
     */
    private function audioAlerts(): Builder
    {
        return SummaryAudio::query()->whereIn('status', [AudioStatus::Failed, AudioStatus::Stale]);
    }
}
