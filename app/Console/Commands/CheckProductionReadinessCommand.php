<?php

namespace App\Console\Commands;

use App\Enums\ContentPageType;
use App\Models\Book;
use App\Models\ContentPage;
use App\Models\Coupon;
use App\Models\MembershipPlan;
use App\Models\Testimonial;
use App\Models\User;
use App\Repositories\SettingRepository;
use App\Services\Push\FcmClient;
use Database\Seeders\RealisticDemoSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

#[Signature('readora:check-production')]
#[Description('Check the settings that must be correct before going live')]
class CheckProductionReadinessCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SettingRepository $settings): int
    {
        $legalPublished = ContentPage::query()
            ->where('type', ContentPageType::Page)
            ->whereIn('slug', ContentPage::REQUIRED_SLUGS)
            ->where('is_published', true)
            ->count() === count(ContentPage::REQUIRED_SLUGS);

        $checks = [
            'APP_ENV is production' => app()->isProduction(),
            'APP_DEBUG is off' => ! config('app.debug'),
            'APP_URL uses HTTPS' => str_starts_with((string) config('app.url'), 'https://'),
            'Preview catalog is off' => ! config('readora.preview_catalog'),
            'RingkasPaham sync is off' => ! config('services.ringkaspaham.enabled'),
            'No crawled books remain' => ! Book::query()->whereNull('managed_at')->exists(),
            'No demo accounts remain' => ! User::query()->where('email', 'like', '%@readora.test')->exists(),
            'No demo coupons remain' => ! Coupon::query()->whereIn('code', ['CONTOH10', 'CONTOH100'])->exists(),
            'No demo readers remain' => ! User::query()->whereIn('email', array_column(RealisticDemoSeeder::people(), 'email'))->exists(),
            'No demo testimonials remain' => ! Testimonial::query()->whereIn('name', RealisticDemoSeeder::testimonialNames())->exists(),
            'No demo books remain' => ! Book::query()->where('slug', 'like', 'contoh-%')->exists(),
            'Queue is not sync' => config('queue.default') !== 'sync',
            'SingaPay is configured' => collect(['partner_id', 'client_id', 'client_secret', 'account_id'])->every(fn (string $key): bool => filled(config("services.singapay.{$key}"))),
            'SingaPay uses production' => ! str_contains((string) config('services.singapay.base_url'), 'sandbox'),
            // Without it, readers on an iPhone below the minimum version cannot reach the update.
            'iOS App Store link is set' => filled($settings->storeUrls()['ios']),
            'A membership plan is active' => MembershipPlan::query()->where('is_active', true)->exists(),
            'Legal pages are published' => $legalPublished,
            'OpenAI voice is configured' => $settings->isVoiceConfigured(),
            'ffmpeg is available' => Process::run([(string) config('services.ffmpeg.path'), '-version'])->successful(),
            'Firebase push is configured' => app(FcmClient::class)->isConfigured(),
        ];

        foreach ($checks as $label => $isReady) {
            $this->components->twoColumnDetail($label, $isReady ? '<fg=green>OK</>' : '<fg=red>PERLU DIBERESKAN</>');
        }

        return in_array(false, $checks, true) ? self::FAILURE : self::SUCCESS;
    }
}
