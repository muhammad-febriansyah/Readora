<?php

namespace App\Jobs;

use App\Enums\ContentLocale;
use App\Models\Announcement;
use App\Services\Push\FcmClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Sends an announcement as a push notification to the phones subscribed to the topic of each
 * app language (`announcements-id`, `announcements-en`, `announcements-ms`), each in its own
 * language, or in the first filled language when that one is empty.
 */
class SendAnnouncementPush implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120];

    public function __construct(public Announcement $announcement) {}

    public function handle(FcmClient $fcm): void
    {
        $fallbackTitle = (string) collect($this->announcement->title)->filter()->first();
        $fallbackBody = (string) collect($this->announcement->body)->filter()->first();
        $data = array_filter([
            'type' => 'announcement',
            'announcement_id' => (string) $this->announcement->id,
            'link' => $this->announcement->link_url,
        ], fn (?string $value): bool => $value !== null && $value !== '');

        foreach (ContentLocale::cases() as $locale) {
            $fcm->sendToTopic(
                "announcements-{$locale->value}",
                ($this->announcement->title[$locale->value] ?? null) ?: $fallbackTitle,
                ($this->announcement->body[$locale->value] ?? null) ?: $fallbackBody,
                $data,
            );
        }
    }
}
