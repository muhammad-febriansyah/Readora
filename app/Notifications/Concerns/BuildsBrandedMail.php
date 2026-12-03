<?php

namespace App\Notifications\Concerns;

use App\Enums\SettingGroup;
use App\Repositories\SettingRepository;
use Carbon\CarbonInterface;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Builds a Readora email from structured content, rendered by resources/views/emails/branded.blade.php.
 * Only title, button, and reason are required; every other block is left out when not given.
 *
 * @phpstan-type BrandedContent array{
 *     title: string,
 *     button: array{label: string, url: string, tone?: 'primary'|'danger'},
 *     reason: string,
 *     preheader?: string,
 *     badge?: array{text: string, tone: 'success'|'warning'|'danger'}|null,
 *     paragraphs?: list<string>,
 *     plan?: array{label: string, name: string, until: string, days: int, days_label: string}|null,
 *     stats?: list<array{value: string, label: string}>,
 *     device?: array{name: string, detail: string}|null,
 *     rows?: list<array{label: string, value: string, tone?: 'danger'}>,
 *     total?: array{label: string, value: string, highlight: bool}|null,
 *     closing?: list<string>,
 *     note?: string|null,
 *     links?: list<array{label: string, url: string}>,
 * }
 */
trait BuildsBrandedMail
{
    /**
     * @param  BrandedContent  $content
     */
    protected function brandedMail(string $subject, array $content): MailMessage
    {
        $settings = app(SettingRepository::class);

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.branded', ['email' => [
                'preheader' => $content['preheader'] ?? $content['title'],
                'badge' => $content['badge'] ?? null,
                'title' => $content['title'],
                'paragraphs' => $content['paragraphs'] ?? [],
                'plan' => $content['plan'] ?? null,
                'stats' => $content['stats'] ?? [],
                'device' => $content['device'] ?? null,
                'rows' => $content['rows'] ?? [],
                'total' => $content['total'] ?? null,
                'closing' => $content['closing'] ?? [],
                'button' => ['tone' => 'primary', ...$content['button']],
                'note' => $content['note'] ?? null,
                'reason' => $content['reason'],
                'links' => $content['links'] ?? $this->defaultLinks($settings),
                'logo_url' => $settings->branding()['logo_url'] ?? asset('brand/readora-logo.png'),
            ]]);
    }

    /**
     * Help goes to the contact email when one is set, and the privacy policy is always linked.
     *
     * @return list<array{label: string, url: string}>
     */
    protected function defaultLinks(SettingRepository $settings): array
    {
        $contactEmail = $settings->group(SettingGroup::Contact)['email'] ?? null;

        return [
            ['label' => __('emails.footer.help'), 'url' => filled($contactEmail) ? "mailto:{$contactEmail}" : route('home')],
            ['label' => __('emails.footer.privacy'), 'url' => route('pages.show', 'privacy')],
        ];
    }

    protected function rupiah(int $amount): string
    {
        return 'Rp'.number_format($amount, 0, ',', '.');
    }

    /**
     * A date like "2 Desember 2027" in the language of the email.
     */
    protected function longDate(CarbonInterface $date): string
    {
        return $date->copy()->locale(app()->getLocale())->translatedFormat('j F Y');
    }
}
