<?php

namespace App\Actions\Books;

use App\Enums\SettingGroup;
use App\Models\Book;
use App\Repositories\SettingRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class SaveBookAction
{
    public const string DISK = 'public';

    public function __construct(private SettingRepository $settings, private SyncBookAuthorsAction $syncAuthors) {}

    /**
     * Create or update a book with its translations and cover.
     *
     * @param  array<string, mixed>  $validated
     */
    public function handle(array $validated, ?Book $book = null): Book
    {
        $book ??= new Book;
        $translations = $this->filledTranslations($validated['translations']);
        $primary = $this->primaryTranslation($translations);

        $previousCover = $book->cover_image_path;
        $upload = $validated['cover'] ?? null;
        $coverPath = match (true) {
            $upload instanceof UploadedFile => $this->storeCover($upload),
            (bool) ($validated['remove_cover'] ?? false) => null,
            default => $previousCover,
        };

        DB::transaction(function () use ($book, $validated, $translations, $primary, $coverPath): void {
            $book->fill([
                'slug' => $validated['slug'] ?? $book->slug ?? $this->uniqueSlug($primary['title']),
                'title' => $primary['title'],
                'author' => $validated['author'],
                'category_id' => $validated['category_id'],
                'sub_category_id' => $validated['sub_category_id'] ?? null,
                'tier' => $validated['tier'] ?? null,
                'status' => $validated['status'],
                'access_level' => $validated['access_level'],
                'is_featured' => $validated['is_featured'],
                'is_popular' => $validated['is_popular'],
                'rating' => $validated['rating'] ?? null,
                'rating_count' => $validated['rating_count'] ?? 0,
                'tags' => $primary['tags'],
            ]);
            $book->cover_image_path = $coverPath;
            $book->managed_at = now();
            $book->save();

            foreach ($translations as $locale => $translation) {
                $book->translations()->updateOrCreate(['locale' => $locale], $translation);
            }

            $this->syncAuthors->handle($book, $validated['author']);
            $this->syncRelatedBooks($book, $validated['related_book_ids'] ?? []);
        });

        if ($previousCover !== null && $previousCover !== $coverPath) {
            Storage::disk(self::DISK)->delete($previousCover);
        }

        return $book;
    }

    /**
     * @param  array<string, array<string, ?string>>  $translations
     * @return array<string, array{title: string, overview: ?string, learning_points: ?list<string>, target_readers: ?list<string>, author_bio: ?string, tags: ?list<string>}>
     */
    private function filledTranslations(array $translations): array
    {
        $filled = [];

        foreach ($translations as $locale => $translation) {
            if (blank($translation['title'] ?? null)) {
                continue;
            }

            $filled[$locale] = [
                'title' => trim($translation['title']),
                'overview' => $translation['overview'] ?? null,
                'learning_points' => $this->splitList($translation['learning_points'] ?? null, '/\R/u'),
                'target_readers' => $this->splitList($translation['target_readers'] ?? null, '/\R/u'),
                'author_bio' => $translation['author_bio'] ?? null,
                'tags' => $this->splitList($translation['tags'] ?? null, '/,/'),
            ];
        }

        return $filled;
    }

    /**
     * @param  array<string, array{title: string, overview: ?string, learning_points: ?list<string>, target_readers: ?list<string>, author_bio: ?string, tags: ?list<string>}>  $translations
     * @return array{title: string, overview: ?string, learning_points: ?list<string>, target_readers: ?list<string>, author_bio: ?string, tags: ?list<string>}
     */
    private function primaryTranslation(array $translations): array
    {
        $defaultLocale = $this->settings->group(SettingGroup::Content)['default_locale'];

        return $translations[$defaultLocale] ?? reset($translations);
    }

    /**
     * @return list<string>|null
     */
    private function splitList(?string $value, string $separator): ?array
    {
        if (blank($value)) {
            return null;
        }

        $items = array_values(array_filter(array_map(trim(...), preg_split($separator, $value) ?: []), filled(...)));

        return $items === [] ? null : $items;
    }

    /**
     * @param  list<int|string>  $relatedBookIds
     */
    private function syncRelatedBooks(Book $book, array $relatedBookIds): void
    {
        $book->relatedBooks()->sync(
            collect($relatedBookIds)->values()->mapWithKeys(fn (int|string $id, int $position): array => [(int) $id => ['position' => $position]])->all(),
        );
    }

    private function storeCover(UploadedFile $file): string
    {
        return $file->store('book-covers', self::DISK)
            ?: throw new RuntimeException('The book cover could not be stored.');
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'buku';
        $slug = $base;
        $suffix = 2;

        while (Book::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
