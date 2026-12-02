<?php

use App\Enums\ContentPageType;
use App\Models\Announcement;
use App\Models\Banner;
use App\Models\ContentPage;
use App\Models\Coupon;
use App\Models\Faq;
use App\Models\MembershipPlan;
use App\Models\Testimonial;
use App\Models\User;
use App\Services\Speech\SummaryAudioStorage;
use Database\Seeders\DemoCatalogSeeder;
use Database\Seeders\FaqSeeder;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake(SummaryAudioStorage::DISK);
    Process::fake(['*' => Process::result(exitCode: 1)]);
});

test('purging the demo catalog removes its accounts, coupons, and placeholders but keeps the plans', function () {
    $this->seed(DemoCatalogSeeder::class);
    $reader = User::factory()->create(['email' => 'pembaca@gmail.com']);
    $plan = MembershipPlan::query()->where('slug', 'contoh-tahunan')->sole();
    $plan->update(['price' => 359000]);

    $this->artisan('readora:purge-demo-catalog', ['--force' => true])->assertSuccessful();

    expect(User::query()->where('email', 'like', '%@readora.test')->exists())->toBeFalse()
        ->and($reader->fresh())->not->toBeNull()
        ->and(Coupon::query()->whereIn('code', ['CONTOH10', 'CONTOH100'])->exists())->toBeFalse()
        ->and(Faq::query()->count())->toBe(0)
        ->and(Testimonial::query()->count())->toBe(0)
        ->and(Banner::query()->where('link_url', 'like', 'https://readora.test/contoh/%')->exists())->toBeFalse()
        ->and(Announcement::query()->where('link_url', 'like', 'https://readora.test/contoh/%')->exists())->toBeFalse()
        ->and(ContentPage::query()->where('type', ContentPageType::Blog)->where('slug', 'contoh-artikel')->exists())->toBeFalse()
        ->and(MembershipPlan::query()->orderBy('sort_order')->pluck('name')->all())->toBe(['Bulanan', 'Tahunan', 'Keluarga'])
        ->and($plan->fresh()->price)->toBe(359000)
        ->and($plan->fresh()->description)->toBe('Hemat lebih banyak dengan akses penuh selama setahun.');
});

test('an admin on a demo address is kept and pointed out', function () {
    User::factory()->admin()->create(['email' => 'admin@readora.test']);

    $this->artisan('readora:purge-demo-catalog', ['--force' => true])
        ->expectsOutputToContain('admin@readora.test')
        ->assertSuccessful();

    expect(User::query()->where('email', 'admin@readora.test')->exists())->toBeTrue();
});

test('nothing is deleted without confirmation', function () {
    User::factory()->create(['email' => 'gratis@readora.test']);

    $this->artisan('readora:purge-demo-catalog')
        ->expectsConfirmation('Hapus data di atas dari database ini? Ini tidak bisa dibatalkan.', 'no')
        ->assertFailed();

    expect(User::query()->where('email', 'gratis@readora.test')->exists())->toBeTrue();
});

test('the FAQ seeder replaces the placeholders and keeps answers an admin edited', function () {
    Faq::query()->create(['category' => 'general', 'question' => ['id' => 'Pertanyaan contoh?'], 'answer' => ['id' => 'Jawaban contoh.'], 'is_active' => true, 'sort_order' => 1]);
    $edited = Faq::query()->create(['category' => 'general', 'question' => ['id' => 'Apa itu Readora?'], 'answer' => ['id' => 'Jawaban dari admin.'], 'is_active' => true, 'sort_order' => 1]);

    $this->seed(FaqSeeder::class);
    $this->seed(FaqSeeder::class);

    expect(Faq::query()->whereJsonContains('question->id', 'Pertanyaan contoh?')->exists())->toBeFalse()
        ->and(Faq::query()->count())->toBe(10)
        ->and($edited->fresh()->answer['id'])->toBe('Jawaban dari admin.');
});
