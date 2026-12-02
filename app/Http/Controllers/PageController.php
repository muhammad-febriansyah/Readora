<?php

namespace App\Http\Controllers;

use App\Enums\ContentLocale;
use App\Enums\ContentPageType;
use App\Repositories\ContentPageRepository;
use App\Repositories\SettingRepository;
use App\Services\ArticleOutline;
use App\Services\ContentLocaleResolver;
use App\Services\PublicSeo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    /**
     * A published static page such as the privacy policy.
     */
    public function __invoke(Request $request, string $slug, ContentPageRepository $pages, ContentLocaleResolver $locales, ArticleOutline $outline, SettingRepository $settings, PublicSeo $seo): Response
    {
        $page = $pages->findPublished(ContentPageType::Page, $slug);
        abort_if($page === null, 404);

        $translation = $pages->translationFor($page, $locales->resolve($request));
        abort_if($translation === null, 404);

        return Inertia::render('page', [
            'page' => [
                'slug' => $page->slug,
                'title' => $translation->title,
                'excerpt' => $translation->excerpt,
                'body' => $outline->build($translation->body)['html'],
                'locale' => $translation->locale->value,
                'locales' => $pages->localesOf($page),
                'updated_at' => $page->updated_at?->toIso8601String(),
            ],
            'locales' => array_map(fn (ContentLocale $locale): array => ['value' => $locale->value, 'label' => $locale->label()], ContentLocale::cases()),
            'footer' => $settings->publicFooter(),
            'seo' => $seo->page($translation->title, $translation->excerpt, locale: $translation->locale->value),
        ]);
    }
}
