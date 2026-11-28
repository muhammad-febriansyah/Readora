<?php

namespace App\Http\Controllers;

use App\Repositories\BookRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Show the development book catalog, or send visitors to the admin login outside development.
     */
    public function __invoke(Request $request, BookRepository $books): Response|RedirectResponse
    {
        if (! config('services.ringkaspaham.enabled')) {
            return to_route($request->user() ? 'dashboard' : 'login');
        }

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
