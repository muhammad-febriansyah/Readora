<?php

namespace App\Http\Controllers;

use App\Repositories\BookRepository;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Show the crawled book catalog, which only exists while developing.
     */
    public function __invoke(Request $request, BookRepository $books): Response
    {
        abort_unless(config('services.ringkaspaham.enabled'), 404);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:255'],
        ]);

        $search = filled($filters['search'] ?? null) ? trim($filters['search']) : null;
        $category = filled($filters['category'] ?? null) ? $filters['category'] : null;

        return Inertia::render('welcome', [
            'books' => $books->paginateCatalog($search, $category),
            'categories' => fn (): array => $books->mainCategoryCounts(),
            'totalBooks' => fn (): int => $books->count(),
            'filters' => [
                'search' => $search,
                'category' => $category,
            ],
        ]);
    }
}
