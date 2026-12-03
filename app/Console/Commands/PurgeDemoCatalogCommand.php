<?php

namespace App\Console\Commands;

use App\Enums\ContentPageType;
use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\Banner;
use App\Models\ContentPage;
use App\Models\Coupon;
use App\Models\Faq;
use App\Models\MembershipPlan;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\RealisticDemoSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('readora:purge-demo-catalog {--force : Delete without asking}')]
#[Description('Remove what DemoCatalogSeeder left behind: demo accounts, demo coupons, and placeholder FAQs, testimonials, banners, announcements, and blog post. Demo plans keep their prices and get real names.')]
class PurgeDemoCatalogCommand extends Command
{
    /**
     * The coupons DemoCatalogSeeder creates. CONTOH100 gives a free membership.
     */
    private const array DEMO_COUPONS = ['CONTOH10', 'CONTOH100'];

    /**
     * Names and descriptions readers see for the plans DemoCatalogSeeder creates.
     *
     * @var array<string, array{name: string, description: string}>
     */
    private const array PLAN_NAMES = [
        'contoh-bulanan' => ['name' => 'Bulanan', 'description' => 'Akses semua ringkasan teks dan audio selama 30 hari.'],
        'contoh-tahunan' => ['name' => 'Tahunan', 'description' => 'Hemat lebih banyak dengan akses penuh selama setahun.'],
        'contoh-keluarga' => ['name' => 'Keluarga', 'description' => 'Sekali bayar untuk 4 akun, progres masing-masing terpisah.'],
    ];

    private const string PLACEHOLDER_PLAN_DESCRIPTION = 'Paket contoh untuk pengembangan aplikasi.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $demoAccounts = User::query()->where('email', 'like', '%@readora.test');
        $readerIds = (clone $demoAccounts)->where('role', '!=', UserRole::Admin)->pluck('id');
        // Admins are never deleted here, so nobody is locked out, but their seeded password is a risk.
        $adminEmails = (clone $demoAccounts)->where('role', UserRole::Admin)->pluck('email');

        $coupons = Coupon::query()->whereIn('code', self::DEMO_COUPONS);
        $faqs = Faq::query()->whereJsonContains('question->id', 'Pertanyaan contoh?');
        $testimonials = Testimonial::query()->where('name', 'Pembaca Contoh');
        $banners = Banner::query()->where('link_url', 'like', 'https://readora.test/contoh/%');
        $announcements = Announcement::query()->where('link_url', 'https://readora.test/contoh/pengumuman');
        $posts = ContentPage::query()->where('type', ContentPageType::Blog)->where('slug', 'contoh-artikel');
        $plans = MembershipPlan::query()->whereIn('slug', array_keys(self::PLAN_NAMES))->where('name', 'like', 'Contoh %');

        $found = [
            'Akun demo (@readora.test)' => $readerIds->count(),
            'Kupon demo (CONTOH10, CONTOH100)' => (clone $coupons)->count(),
            'FAQ "Pertanyaan contoh?"' => (clone $faqs)->count(),
            'Testimoni "Pembaca Contoh"' => (clone $testimonials)->count(),
            'Banner contoh' => (clone $banners)->count(),
            'Pengumuman contoh' => (clone $announcements)->count(),
            'Artikel "contoh-artikel"' => (clone $posts)->count(),
            'Paket bernama "Contoh ..." (diganti nama, harga tetap)' => (clone $plans)->count(),
        ];

        foreach ($adminEmails as $email) {
            $this->components->warn("Admin {$email} memakai alamat demo dan tidak dihapus. Ganti email dan password-nya.");
        }

        if (array_sum($found) === 0) {
            $this->components->info('Tidak ada sisa data demo katalog.');

            return self::SUCCESS;
        }

        foreach ($found as $label => $count) {
            $this->components->twoColumnDetail($label, (string) $count);
        }

        if (! $this->option('force') && ! $this->confirm('Hapus data di atas dari database ini? Ini tidak bisa dibatalkan.')) {
            return self::FAILURE;
        }

        DB::transaction(function () use ($readerIds, $coupons, $faqs, $testimonials, $banners, $announcements, $posts, $plans): void {
            RealisticDemoSeeder::purge($readerIds);
            $coupons->delete();
            $faqs->delete();
            $testimonials->delete();
            $banners->delete();
            $announcements->delete();
            $posts->delete();

            $plans->get()->each(function (MembershipPlan $plan): void {
                $plan->update([
                    'name' => self::PLAN_NAMES[$plan->slug]['name'],
                    'description' => $plan->description === self::PLACEHOLDER_PLAN_DESCRIPTION ? self::PLAN_NAMES[$plan->slug]['description'] : $plan->description,
                ]);
            });
        });

        $this->components->info('Data demo katalog sudah dibersihkan. Jalankan db:seed --class=SiteContentSeeder untuk mengisi FAQ produk.');

        return self::SUCCESS;
    }
}
