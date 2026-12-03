<?php

use App\Actions\Ai\ProfileBookAction;
use App\Enums\ContentLocale;
use App\Enums\NarrationStyle;
use App\Enums\SummaryWritingStyle;
use App\Models\Book;
use App\Models\Category;
use App\Models\SummaryDraft;
use App\Models\User;
use App\Services\SummaryTheme;
use Illuminate\Support\Facades\Queue;

/**
 * The AI knows every book well except the ones listed as low.
 *
 * @param  list<string>  $lowSlugs
 */
function fakeBookProfiles(array $lowSlugs = []): void
{
    $profiles = Mockery::mock(ProfileBookAction::class);
    $profiles->shouldReceive('handle')->andReturnUsing(fn (Book $book): array => ['knowledge' => in_array($book->slug, $lowSlugs, true) ? 'low' : 'high']);
    app()->instance(ProfileBookAction::class, $profiles);
}

function bookInCategory(string $slug, string $category): Book
{
    return Book::factory()->for(Category::query()->firstOrCreate(['name' => $category]))->create(['slug' => $slug, 'title' => ucfirst($slug)]);
}

function summaryList(string ...$slugs): string
{
    $path = tempnam(sys_get_temp_dir(), 'summary-list');
    file_put_contents($path, "# Contoh daftar\n\n".implode("\n", $slugs)."\n");

    return $path;
}

beforeEach(function () {
    Queue::fake();
    config(['services.openai.key' => 'sk-proj-abcdefghijklmnopqrstuvwxyz1234']);
    User::factory()->admin()->create();
});

test('each category gets a writing style and a narration style that fit it', function (?string $category, SummaryWritingStyle $writing, NarrationStyle $narration) {
    $theme = SummaryTheme::forCategory($category);

    expect($theme->writingStyle)->toBe($writing)->and($theme->narrationStyle)->toBe($narration);
})->with([
    ['Career & Business', SummaryWritingStyle::SemiFormal, NarrationStyle::Teacher],
    ['Money & Economics', SummaryWritingStyle::SemiFormal, NarrationStyle::Teacher],
    ['Fiction', SummaryWritingStyle::Storytelling, NarrationStyle::Storyteller],
    ['Biography & Memoir', SummaryWritingStyle::Storytelling, NarrationStyle::Storyteller],
    ['Health & Meditation', SummaryWritingStyle::SemiFormal, NarrationStyle::Calm],
    ['Science & Technology', SummaryWritingStyle::SemiFormal, NarrationStyle::Teacher],
    ['Inspiration & Personal Growth', SummaryWritingStyle::Casual, NarrationStyle::Warm],
    [null, SummaryWritingStyle::Casual, NarrationStyle::Warm],
]);

test('the batch queues a draft per language in the style of the book theme', function () {
    fakeBookProfiles();
    $book = bookInCategory('good-to-great', 'Career & Business');

    $this->artisan('readora:generate-summaries', ['list' => summaryList('good-to-great', 'buku-hilang')])
        ->expectsOutputToContain('buku-hilang')
        ->assertSuccessful();

    $drafts = SummaryDraft::query()->get();
    expect($drafts)->toHaveCount(3)
        ->and($drafts->pluck('locale')->map->value->sort()->values()->all())->toBe(['en', 'id', 'ms'])
        ->and($drafts->every(fn (SummaryDraft $draft): bool => $draft->style === SummaryWritingStyle::SemiFormal && $draft->auto_apply && $draft->auto_voice))->toBeTrue()
        ->and($book->summaries()->sole()->duration_minutes)->toBe(15)
        ->and($book->translations()->where('locale', ContentLocale::Malay)->value('narration_style'))->toBe(NarrationStyle::Teacher);
});

test('books the AI barely knows are skipped unless asked for', function () {
    fakeBookProfiles(lowSlugs: ['buku-langka']);
    bookInCategory('buku-langka', 'Fiction');

    $this->artisan('readora:generate-summaries', ['list' => summaryList('buku-langka')])->assertSuccessful();
    expect(SummaryDraft::query()->count())->toBe(0);

    $this->artisan('readora:generate-summaries', ['list' => summaryList('buku-langka'), '--include-low' => true, '--locales' => 'id'])->assertSuccessful();
    expect(SummaryDraft::query()->count())->toBe(1);
});

test('a check run and a pilot run only touch what they are asked to', function () {
    fakeBookProfiles();
    bookInCategory('sapiens', 'Culture & Humanity');
    bookInCategory('atomic-habits', 'Inspiration & Personal Growth');
    $list = summaryList('sapiens', 'atomic-habits');

    $this->artisan('readora:generate-summaries', ['list' => $list, '--check' => true])->assertSuccessful();
    expect(SummaryDraft::query()->count())->toBe(0);

    $this->artisan('readora:generate-summaries', ['list' => $list, '--only' => 'atomic-habits', '--locales' => 'id,en'])->assertSuccessful();
    $this->artisan('readora:generate-summaries', ['list' => $list, '--only' => 'atomic-habits', '--locales' => 'id,en'])->assertSuccessful();

    expect(SummaryDraft::query()->count())->toBe(2)
        ->and(SummaryDraft::query()->pluck('style')->unique()->all())->toBe([SummaryWritingStyle::Casual]);
});

test('the batch stops without an OpenAI key', function () {
    config(['services.openai.key' => null]);
    bookInCategory('zero-to-one', 'Career & Business');

    $this->artisan('readora:generate-summaries', ['list' => summaryList('zero-to-one')])->assertFailed();

    expect(SummaryDraft::query()->count())->toBe(0);
});
