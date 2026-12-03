<?php

namespace App\Repositories;

use App\Models\Book;
use App\Models\Category;
use App\Models\SubCategory;
use App\Services\CatalogCache;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * @phpstan-type BookRow array{
 *     slug: string,
 *     title: string,
 *     author: ?string,
 *     category_id: int,
 *     sub_category_id: ?int,
 *     rating: ?float,
 *     rating_count: int,
 *     is_featured: bool,
 *     is_popular: bool,
 *     tags: ?list<string>,
 *     tier: ?string,
 *     source_created_at: ?CarbonInterface,
 * }
 */
class BookRepository
{
    /**
     * Columns the admin book list may be sorted by.
     *
     * @var list<string>
     */
    public const array ADMIN_SORTABLE_COLUMNS = ['title', 'author', 'status', 'updated_at'];

    /**
     * Page sizes offered by the admin book list.
     *
     * @var list<int>
     */
    public const array ADMIN_PAGE_SIZES = [10, 20, 50];

    /**
     * Columns refreshed when a book with the same slug already exists.
     *
     * @var list<string>
     */
    private const array UPDATABLE_COLUMNS = [
        'title',
        'author',
        'category_id',
        'sub_category_id',
        'rating',
        'rating_count',
        'is_featured',
        'is_popular',
        'tags',
        'tier',
        'source_created_at',
    ];

    /**
     * Columns exposed on the public catalog.
     *
     * @var list<string>
     */
    private const array CATALOG_COLUMNS = [
        'id',
        'slug',
        'title',
        'author',
        'category_id',
        'sub_category_id',
        'cover_image_path',
        'rating',
        'rating_count',
        'is_featured',
        'is_popular',
        'tags',
        'tier',
        'source_created_at',
    ];

    /**
     * Resolved ids by category name, then sub category name, for the lifetime of a sync.
     *
     * @var array<string, array{id: int, subCategories: array<string, int>}>
     */
    private array $resolvedCategories = [];

    public function __construct(private CatalogCache $catalogCache) {}

    /**
     * Paginate the public catalog, optionally filtered by a title/author search and main category.
     *
     * @return LengthAwarePaginator<int, Book>
     */
    public function paginateCatalog(?string $search = null, ?string $mainCategory = null, int $perPage = 24): LengthAwarePaginator
    {
        return Book::query()
            ->select(self::CATALOG_COLUMNS)
            ->with(['category:id,name', 'subCategory:id,name'])
            ->when($search, function ($query, string $search): void {
                $pattern = '%'.addcslashes($search, '%_\\').'%';

                $query->where(fn ($query) => $query->whereLike('title', $pattern)->orWhereLike('author', $pattern));
            })
            ->when($mainCategory, fn ($query, string $mainCategory) => $query->whereRelation('category', 'name', $mainCategory))
            ->orderByDesc('is_featured')
            ->orderByDesc('is_popular')
            ->orderBy('title')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Main categories with how many books each one holds, largest first.
     *
     * @return list<array{name: string, count: int}>
     */
    public function mainCategoryCounts(): array
    {
        return $this->catalogCache->remember('main-category-counts', fn (): array => Category::query()
            ->whereHas('books')
            ->withCount('books')
            ->orderByDesc('books_count')
            ->orderBy('name')
            ->get()
            ->map(fn (Category $category): array => ['name' => $category->name, 'count' => (int) $category->getAttribute('books_count')])
            ->values()
            ->all());
    }

    /**
     * Find or create the category and sub category rows for the given names.
     *
     * @return array{category_id: int, sub_category_id: ?int}
     */
    public function resolveCategoryIds(string $categoryName, ?string $subCategoryName): array
    {
        $this->resolvedCategories[$categoryName] ??= [
            'id' => Category::query()->firstOrCreate(['name' => $categoryName])->id,
            'subCategories' => [],
        ];

        $categoryId = $this->resolvedCategories[$categoryName]['id'];

        if ($subCategoryName === null) {
            return ['category_id' => $categoryId, 'sub_category_id' => null];
        }

        $this->resolvedCategories[$categoryName]['subCategories'][$subCategoryName] ??= SubCategory::query()
            ->firstOrCreate(['category_id' => $categoryId, 'name' => $subCategoryName])
            ->id;

        return [
            'category_id' => $categoryId,
            'sub_category_id' => $this->resolvedCategories[$categoryName]['subCategories'][$subCategoryName],
        ];
    }

    /**
     * Total number of books in the catalog.
     */
    public function count(): int
    {
        return $this->catalogCache->remember('book-count', fn (): int => Book::query()->count());
    }

    /**
     * Insert or update books by slug, leaving books edited by an admin untouched.
     *
     * @param  list<BookRow>  $rows
     * @return int Number of rows processed.
     */
    public function upsertMany(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        $managedSlugs = Book::query()
            ->whereNotNull('managed_at')
            ->whereIn('slug', array_column($rows, 'slug'))
            ->pluck('slug')
            ->flip();

        $syncableRows = array_values(array_filter($rows, fn (array $row): bool => ! $managedSlugs->has($row['slug'])));

        // Bulk upserts bypass model casts, so JSON columns must be encoded here.
        $syncableRows = array_map(fn (array $row): array => [
            ...$row,
            'tags' => $row['tags'] === null ? null : json_encode($row['tags'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ], $syncableRows);

        if ($syncableRows !== []) {
            Book::upsert($syncableRows, uniqueBy: ['slug'], update: self::UPDATABLE_COLUMNS);
            // Bulk upserts skip model events, so invalidate the cached catalog here.
            $this->catalogCache->flush();
        }

        return count($rows);
    }

    /**
     * Paginate books for the admin list.
     *
     * @param  value-of<self::ADMIN_SORTABLE_COLUMNS>|null  $sort
     * @param  'asc'|'desc'  $direction
     * @return LengthAwarePaginator<int, Book>
     */
    public function paginateForAdmin(?string $search, ?int $categoryId, ?string $status, ?string $sort = null, string $direction = 'asc', int $perPage = 20): LengthAwarePaginator
    {
        return Book::query()
            ->select(['id', 'slug', 'title', 'author', 'category_id', 'cover_image_path', 'status', 'access_level', 'updated_at'])
            ->with(['category:id,name', 'translations:id,book_id,locale'])
            ->withCount('summaries')
            ->when($search, function ($query, string $search): void {
                $pattern = '%'.addcslashes($search, '%_\\').'%';

                $query->where(fn ($query) => $query
                    ->whereLike('title', $pattern)
                    ->orWhereLike('author', $pattern)
                    ->orWhereRelation('translations', 'title', 'like', $pattern));
            })
            ->when($categoryId, fn ($query, int $categoryId) => $query->where('category_id', $categoryId))
            ->when($status, fn ($query, string $status) => $query->where('status', $status))
            ->when(
                $sort,
                fn ($query, string $sort) => $query->orderBy($sort, $direction)->orderBy('id', $direction),
                fn ($query) => $query->orderByDesc('managed_at')->orderBy('title'),
            )
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Categories for list filters, without their sub categories.
     *
     * @return list<array{id: int, name: string}>
     */
    public function categoryFilterOptions(): array
    {
        return $this->catalogCache->remember('category-filter-options', fn (): array => Category::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Category $category): array => ['id' => $category->id, 'name' => $category->name])
            ->values()
            ->all());
    }

    /**
     * Categories with their sub categories for form selects.
     *
     * @return list<array{id: int, name: string, sub_categories: list<array{id: int, name: string}>}>
     */
    public function categoryOptions(): array
    {
        return $this->catalogCache->remember('category-options', fn (): array => Category::query()
            ->with(['subCategories' => fn ($query) => $query->select(['id', 'category_id', 'name'])->orderBy('name')])
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'sub_categories' => $category->subCategories
                    ->map(fn (SubCategory $subCategory): array => ['id' => $subCategory->id, 'name' => $subCategory->name])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all());
    }
}
