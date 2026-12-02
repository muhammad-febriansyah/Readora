<?php

use App\Enums\ContentLocale;
use App\Enums\ContentPageType;
use App\Http\Middleware\SetPublicLocale;
use App\Models\ContentPage;
use App\Models\ContentPageTranslation;
use App\Models\MembershipPlan;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A published blog post written in the given languages.
 *
 * @param  list<string>  $locales
 */
function postInLanguages(string $slug, array $locales): ContentPage
{
    $post = ContentPage::query()->create(['type' => ContentPageType::Blog, 'slug' => $slug, 'is_published' => true, 'published_at' => now()]);

    foreach ($locales as $locale) {
        ContentPageTranslation::query()->create([
            'content_page_id' => $post->id,
            'locale' => ContentLocale::from($locale),
            'title' => "Judul {$locale}",
            'excerpt' => 'Ringkas',
            'body' => '<p>Isi</p>',
        ]);
    }

    return $post;
}

test('the website is Indonesian at the plain address, even for an English browser', function () {
    $this->get(route('home'), ['Accept-Language' => 'en-US'])
        ->assertCookieMissing(SetPublicLocale::COOKIE)
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'id')
            ->where('seo.url', route('home'))
            ->where('seo.locale', 'id_ID'));
});

test('a language link switches the website and is remembered for the next pages', function () {
    MembershipPlan::factory()->create(['name' => 'Tahunan']);

    $this->get(route('home', ['locale' => 'en']))
        ->assertCookie(SetPublicLocale::COOKIE, 'en')
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'en')
            ->where('plans.0.name', 'Yearly')
            ->where('seo.url', route('home').'?locale=en')
            ->where('seo.title', 'Readora: Book Summaries in Text and Audio'));

    $this->withCookie(SetPublicLocale::COOKIE, 'en')->get(route('blog.index'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'en')->where('filters.locale', 'en'));

    $this->withCookie(SetPublicLocale::COOKIE, 'en')->get(route('blog.index', ['locale' => 'id']))
        ->assertCookie(SetPublicLocale::COOKIE, 'id')
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'id'));
});

test('an unknown language falls back to Indonesian', function () {
    $this->get(route('home', ['locale' => 'fr']))
        ->assertCookieMissing(SetPublicLocale::COOKIE)
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'id'));
});

test('every page points crawlers to its other languages', function () {
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('seo.alternates', [
        ['hreflang' => 'id', 'url' => route('home')],
        ['hreflang' => 'en', 'url' => route('home').'?locale=en'],
        ['hreflang' => 'ms', 'url' => route('home').'?locale=ms'],
        ['hreflang' => 'x-default', 'url' => route('home')],
    ]));
});

test('a post lists only the languages it is written in and falls back when the visitor language is missing', function () {
    postInLanguages('dua-bahasa', ['id', 'en']);
    $url = route('blog.show', 'dua-bahasa');

    $this->get(route('blog.show', ['slug' => 'dua-bahasa', 'locale' => 'ms']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'ms')
            ->where('post.locale', 'id')
            ->where('seo.alternates', [
                ['hreflang' => 'id', 'url' => $url],
                ['hreflang' => 'en', 'url' => "{$url}?locale=en"],
                ['hreflang' => 'x-default', 'url' => $url],
            ]));

    $this->get(route('blog.show', ['slug' => 'dua-bahasa', 'locale' => 'en']))
        ->assertInertia(fn (Assert $page) => $page->where('post.title', 'Judul en'));
});
