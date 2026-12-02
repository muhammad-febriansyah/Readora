<?php

use App\Enums\ContentPageType;
use App\Enums\OrderStatus;
use App\Enums\RefundStatus;
use App\Enums\SettingGroup;
use App\Models\Book;
use App\Models\Category;
use App\Models\ContentPage;
use App\Models\Faq;
use App\Models\Membership;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RefundRequest;
use App\Models\Testimonial;
use App\Models\User;
use App\Repositories\SettingRepository;
use Database\Seeders\RealisticDemoSeeder;

beforeEach(function () {
    User::factory()->create(['email' => 'admin@readora.id', 'role' => 'admin']);
    Category::factory()->count(3)->create();
    Book::factory()->count(10)->create(['cover_image_path' => 'covers/book.png']);
});

test('the demo seeder builds a year of readers, orders, and marketing content', function () {
    $generic = User::factory()->create(['email' => 'pembaca1@contoh.readora.test']);
    Order::query()->create(['order_number' => 'CONTOH1', 'user_id' => $generic->id, 'membership_plan_id' => null, 'subtotal' => 1, 'total' => 1, 'status' => OrderStatus::Paid]);

    $this->seed(RealisticDemoSeeder::class);

    $emails = array_column(RealisticDemoSeeder::people(), 'email');
    expect(User::query()->whereIn('email', $emails)->count())->toBe(150)
        ->and(User::query()->where('email', 'like', '%@contoh.readora.test')->exists())->toBeFalse()
        ->and(Order::query()->where('order_number', 'CONTOH1')->exists())->toBeFalse()
        ->and(Order::query()->count())->toBeGreaterThan(100)
        ->and(Payment::query()->count())->toBe(Order::query()->count())
        ->and(Membership::query()->whereNotNull('order_id')->count())->toBeGreaterThan(50)
        ->and(RefundRequest::query()->where('status', RefundStatus::Pending)->count())->toBe(2)
        ->and(Faq::query()->where('is_active', true)->count())->toBe(10)
        ->and(Testimonial::query()->whereIn('name', RealisticDemoSeeder::testimonialNames())->count())->toBe(8)
        ->and(collect($emails)->every(fn (string $email): bool => str_ends_with($email, '@readora.id')))->toBeTrue();

    $orders = Order::query()->count();
    $this->seed(RealisticDemoSeeder::class);

    expect(Order::query()->count())->toBe($orders)
        ->and(User::query()->whereIn('email', $emails)->count())->toBe(150);
});

test('the purge command removes the demo readers with their orders but keeps everyone else', function () {
    $this->seed(RealisticDemoSeeder::class);
    $realReader = User::factory()->create(['email' => 'pembeli.asli@gmail.com']);

    $this->artisan('readora:purge-demo-readers', ['--force' => true])->assertSuccessful();

    expect(User::query()->whereIn('email', array_column(RealisticDemoSeeder::people(), 'email'))->exists())->toBeFalse()
        ->and(Order::query()->count())->toBe(0)
        ->and(Testimonial::query()->whereIn('name', RealisticDemoSeeder::testimonialNames())->exists())->toBeFalse()
        ->and($realReader->fresh())->not->toBeNull()
        ->and(User::query()->where('email', 'admin@readora.id')->exists())->toBeTrue();
});

test('the demo seeder refuses to run in production', function () {
    $this->app->detectEnvironment(fn (): string => 'production');

    expect(fn () => app(RealisticDemoSeeder::class)->setContainer($this->app)->__invoke())->toThrow(RuntimeException::class)
        ->and(User::query()->count())->toBe(1);
});

test('the demo seeder fills the site settings except the logo and keeps what an admin set', function () {
    $settings = app(SettingRepository::class);
    $settings->save(SettingGroup::Contact, ['email' => 'tim@readora.id']);

    $this->seed(RealisticDemoSeeder::class);

    expect($settings->group(SettingGroup::Contact))->toBe(['email' => 'tim@readora.id', 'whatsapp' => '6281234567890'])
        ->and($settings->group(SettingGroup::General)['tagline'])->toBe('Read more. Know more. Grow more.')
        ->and($settings->group(SettingGroup::Social)['instagram'])->toBe('https://instagram.com/readora.id')
        ->and($settings->branding()['logo_url'])->toBeNull();
});

test('the demo seeder writes the static pages in every language but keeps text an admin wrote', function () {
    $privacy = ContentPage::query()->firstOrCreate(['type' => ContentPageType::Page, 'slug' => 'privacy'], ['is_published' => true]);
    $privacy->translations()->updateOrCreate(['locale' => 'id'], ['title' => 'Privasi', 'body' => '<p>Teks resmi dari tim legal.</p>']);

    $this->seed(RealisticDemoSeeder::class);

    $pages = ContentPage::query()->where('type', ContentPageType::Page)->with('translations')->get()->keyBy('slug');

    expect($pages->keys()->sort()->values()->all())->toBe(['privacy', 'refund', 'tentang', 'terms'])
        ->and($pages->every(fn (ContentPage $page): bool => $page->translations->count() === 3))->toBeTrue()
        ->and($pages['privacy']->translations->firstWhere('locale.value', 'id')->body)->toBe('<p>Teks resmi dari tim legal.</p>')
        ->and($pages['privacy']->translations->firstWhere('locale.value', 'en')->title)->toBe('Privacy Policy');
});
