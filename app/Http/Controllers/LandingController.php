<?php

namespace App\Http\Controllers;

use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Enums\SettingGroup;
use App\Models\AppScreenshot;
use App\Models\Book;
use App\Models\Category;
use App\Models\Faq;
use App\Models\MembershipPlan;
use App\Models\Testimonial;
use App\Repositories\ContentPageRepository;
use App\Repositories\SettingRepository;
use App\Services\AffiliateCommission;
use App\Services\PublicSeo;
use App\Services\ReadableBooks;
use App\Services\SampleSummary;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class LandingController extends Controller
{
    /**
     * How many covers the moving shelf shows.
     */
    private const int SHELF_SIZE = 24;

    /**
     * The public landing page. Its copy is in Indonesian, so content from the admin is too.
     */
    public function __invoke(ContentPageRepository $pages, SettingRepository $settings, PublicSeo $seo, SampleSummary $sample, AffiliateCommission $commission, ReadableBooks $readableBooks): Response
    {
        $locale = ContentLocale::Indonesian;
        $content = $settings->group(SettingGroup::Content);
        $plans = MembershipPlan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('price')
            ->get(['id', 'name', 'description', 'price', 'compare_at_price', 'seats', 'duration_days']);

        return Inertia::render('landing', [
            'shelf' => $this->shelf(),
            'durations' => array_values(array_map('intval', (array) $content['summary_durations'])),
            'wordsPerMinute' => (int) $content['words_per_minute'],
            'plans' => $plans->toArray(),
            'comparison' => $this->comparison($plans),
            'testimonials' => Testimonial::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (Testimonial $testimonial): array => [
                    'id' => $testimonial->id,
                    'name' => $testimonial->name,
                    'role' => $this->localized($testimonial->role ?? [], $locale),
                    'quote' => $this->localized($testimonial->quote, $locale),
                    'avatar_url' => $testimonial->avatar_url,
                ])
                ->filter(fn (array $testimonial): bool => filled($testimonial['quote']))
                ->values(),
            'faqs' => Faq::query()
                ->where('is_active', true)
                ->orderBy('category')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (Faq $faq): array => [
                    'id' => $faq->id,
                    'question' => $this->localized($faq->question, $locale),
                    'answer' => $this->localized($faq->answer, $locale),
                ])
                ->filter(fn (array $faq): bool => filled($faq['question']) && filled($faq['answer']))
                ->values(),
            'posts' => $pages->latestPosts($locale, 3),
            'categories' => $this->categories($readableBooks, $locale),
            'screenshots' => AppScreenshot::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (AppScreenshot $screenshot): array => ['id' => $screenshot->id, 'title' => $screenshot->title, 'caption' => $screenshot->caption, 'image_url' => $screenshot->image_url])
                ->values(),
            'sample' => $sample->find($locale),
            'affiliateCommission' => $commission->default(),
            'storeQrCodes' => $this->storeQrCodes($settings->storeUrls()),
            'footer' => $settings->publicFooter(),
            'seo' => $seo->page(jsonLd: [$seo->organization(), $seo->website()]),
        ]);
    }

    /**
     * Readora next to other reading services. Readora's column is the single-account plan readers
     * would compare: one paid once, else the one closest to a year.
     *
     * @param  Collection<int, MembershipPlan>  $plans
     * @return array{checked_at: ?string, readora: array{plan: string, price: int, period: ?string, features: array<string, bool>}, competitors: list<array{name: string, price: int, period: ?string, features: array<string, ?bool>, note: ?string}>}|null
     */
    private function comparison(Collection $plans): ?array
    {
        $competitors = config('readora.price_comparison.competitors', []);
        $singleSeat = $plans->where('seats', 1);
        $plan = $singleSeat->firstWhere('duration_days', null)
            ?? $singleSeat->whereNotNull('duration_days')->sortBy(fn (MembershipPlan $plan): int => abs((int) $plan->duration_days - 365))->first()
            ?? $plans->sortBy('price')->first();

        if ($plan === null || $competitors === []) {
            return null;
        }

        return [
            'checked_at' => config('readora.price_comparison.checked_at'),
            'readora' => [
                'plan' => $plan->name,
                'price' => $plan->price,
                'period' => $this->periodName($plan->duration_days),
                'features' => [
                    'indonesian' => true,
                    'local_content' => true,
                    'audio' => true,
                    'one_time' => $plans->contains(fn (MembershipPlan $plan): bool => $plan->duration_days === null),
                ],
            ],
            'competitors' => array_values($competitors),
        ];
    }

    /**
     * "tahun", "bulan", or the number of days; null when the plan never ends.
     */
    private function periodName(?int $days): ?string
    {
        return match (true) {
            $days === null => null,
            $days >= 360 && $days <= 366 => 'tahun',
            $days >= 28 && $days <= 31 => 'bulan',
            default => $days.' hari',
        };
    }

    /**
     * Every category with how many books readers can open in it, the fullest first. These are the
     * books the app lists in the language, so the website never promises more than the app shows.
     *
     * @return list<array{name: string, count: int}>
     */
    private function categories(ReadableBooks $readableBooks, ContentLocale $locale): array
    {
        $counts = $readableBooks->onlyReadable(Book::query(), $locale)
            ->selectRaw('category_id, count(*) as aggregate')
            ->groupBy('category_id')
            ->pluck('aggregate', 'category_id');

        return array_values(Category::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Category $category): array => ['name' => $category->name, 'count' => (int) ($counts[$category->id] ?? 0)])
            ->sortByDesc('count')
            ->all());
    }

    /**
     * QR codes that open the store pages, for visitors on a computer. Only stores with a link get one.
     *
     * @param  array{android: ?string, ios: ?string}  $stores
     * @return array{android: ?string, ios: ?string}
     */
    private function storeQrCodes(array $stores): array
    {
        $writer = new Writer(new ImageRenderer(
            new RendererStyle(160, 1, null, null, Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(1, 64, 43))),
            new SvgImageBackEnd,
        ));

        return array_map(
            fn (?string $url): ?string => $url === null ? null : 'data:image/svg+xml;base64,'.base64_encode($writer->writeString($url)),
            $stores,
        );
    }

    /**
     * Covers for the shelf: published books first, then featured and popular ones.
     *
     * @return list<array{title: string, author: ?string, cover_url: string}>
     */
    private function shelf(): array
    {
        return array_values(Book::query()
            ->whereNotNull('cover_image_path')
            ->orderByRaw('case when status = ? then 0 else 1 end', [BookStatus::Published->value])
            ->orderByDesc('is_featured')
            ->orderByDesc('is_popular')
            ->latest('id')
            ->limit(self::SHELF_SIZE)
            ->get(['id', 'title', 'author', 'cover_image_path'])
            ->map(fn (Book $book): array => ['title' => $book->title, 'author' => $book->author, 'cover_url' => (string) $book->cover_url])
            ->all());
    }

    /**
     * The value in the language, falling back to the first filled language.
     *
     * @param  array<string, string|null>  $values
     */
    private function localized(array $values, ContentLocale $locale): ?string
    {
        return $values[$locale->value] ?? collect($values)->filter()->first();
    }
}
