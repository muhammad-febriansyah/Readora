<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Books\SyncBookAuthorsAction;
use App\Actions\Books\SyncLocalizedFieldsAction;
use App\Enums\ContentLocale;
use App\Http\Controllers\Admin\Concerns\ValidatesListFilters;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveAuthorRequest;
use App\Models\Author;
use App\Models\AuthorTranslation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class AuthorController extends Controller
{
    use ValidatesListFilters;

    /**
     * List authors for admins.
     */
    public function index(Request $request): Response
    {
        $filters = $this->listFilters($request, ['name', 'books_count', 'updated_at']);

        $authors = Author::query()
            ->select(['id', 'slug', 'name', 'photo_path', 'updated_at'])
            ->with('translations:id,author_id,locale')
            ->withCount('books')
            ->when($filters['search'], fn ($query, string $search) => $query->whereLike('name', $this->likePattern($search)))
            ->when(
                $filters['sort'],
                fn ($query, string $sort) => $query->orderBy($sort, $filters['direction'])->orderBy('id'),
                fn ($query) => $query->orderBy('name'),
            )
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (Author $author): array => [
                'id' => $author->id,
                'name' => $author->name,
                'slug' => $author->slug,
                'photo_url' => $author->photo_url,
                'locales' => $author->translations->map(fn (AuthorTranslation $translation): string => $translation->locale->value)->values(),
                'books_count' => (int) $author->getAttribute('books_count'),
                'updated_at' => $author->updated_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/authors/index', [
            'authors' => $authors,
            'filters' => $filters,
            'pageSizes' => $this->pageSizes(),
        ]);
    }

    /**
     * Show the form for creating an author.
     */
    public function create(): Response
    {
        return Inertia::render('admin/authors/create', ['locales' => $this->localeOptions()]);
    }

    /**
     * Store a new author.
     */
    public function store(SaveAuthorRequest $request, SyncLocalizedFieldsAction $syncTranslations): RedirectResponse
    {
        $validated = $request->validated();
        $photoPath = $this->storePhoto($validated['photo'] ?? null);

        $author = DB::transaction(function () use ($validated, $photoPath, $syncTranslations): Author {
            $author = Author::query()->create([
                'slug' => Author::slugFor($validated['name']),
                'name' => $validated['name'],
                'photo_path' => $photoPath,
            ]);
            $syncTranslations->handle($author->translations(), $validated['translations'] ?? [], ['bio']);

            return $author;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Penulis dibuat.']);

        return to_route('admin.authors.edit', $author);
    }

    /**
     * Show the form for editing an author.
     */
    public function edit(Author $author): Response
    {
        $author->load([
            'translations:id,author_id,locale,bio',
            'books' => fn ($query) => $query->select(['books.id', 'books.title', 'books.status'])->orderBy('books.title')->limit(50),
        ])->loadCount('books');

        return Inertia::render('admin/authors/edit', [
            'author' => [
                'id' => $author->id,
                'name' => $author->name,
                'slug' => $author->slug,
                'photo_url' => $author->photo_url,
                'books_count' => (int) $author->getAttribute('books_count'),
                'translations' => (object) $author->translations->mapWithKeys(fn (AuthorTranslation $translation): array => [
                    $translation->locale->value => ['bio' => $translation->bio],
                ])->all(),
                'books' => $author->books->map(fn ($book): array => [
                    'id' => $book->id,
                    'title' => $book->title,
                    'status' => $book->status->value,
                ])->values(),
            ],
            'locales' => $this->localeOptions(),
        ]);
    }

    /**
     * Update an author and the display text of their books.
     */
    public function update(SaveAuthorRequest $request, Author $author, SyncLocalizedFieldsAction $syncTranslations, SyncBookAuthorsAction $syncBookAuthors): RedirectResponse
    {
        $validated = $request->validated();
        $previousPhoto = $author->photo_path;
        $upload = $validated['photo'] ?? null;
        $photoPath = match (true) {
            $upload instanceof UploadedFile => $this->storePhoto($upload),
            $validated['remove_photo'] => null,
            default => $previousPhoto,
        };

        DB::transaction(function () use ($author, $validated, $photoPath, $syncTranslations, $syncBookAuthors): void {
            $author->update([
                'slug' => Author::slugFor($validated['name']),
                'name' => $validated['name'],
                'photo_path' => $photoPath,
            ]);
            $syncTranslations->handle($author->translations(), $validated['translations'] ?? [], ['bio']);

            if ($author->wasChanged('name')) {
                $syncBookAuthors->refreshBooksFor($author);
            }
        });

        if ($previousPhoto !== null && $previousPhoto !== $photoPath) {
            Storage::disk(Author::PHOTO_DISK)->delete($previousPhoto);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Penulis disimpan.']);

        return to_route('admin.authors.edit', $author);
    }

    /**
     * Delete an author that no book uses.
     */
    public function destroy(Author $author): RedirectResponse
    {
        if ($author->books()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Penulis masih terhubung ke buku.']);

            return back();
        }

        $photoPath = $author->photo_path;
        $author->delete();

        if ($photoPath !== null) {
            Storage::disk(Author::PHOTO_DISK)->delete($photoPath);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Penulis dihapus.']);

        return to_route('admin.authors.index');
    }

    private function storePhoto(?UploadedFile $photo): ?string
    {
        if ($photo === null) {
            return null;
        }

        return $photo->store('author-photos', Author::PHOTO_DISK)
            ?: throw new RuntimeException('The author photo could not be stored.');
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function localeOptions(): array
    {
        return array_map(
            fn (ContentLocale $locale): array => ['value' => $locale->value, 'label' => $locale->label()],
            ContentLocale::cases(),
        );
    }
}
