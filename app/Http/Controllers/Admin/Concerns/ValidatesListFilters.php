<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

trait ValidatesListFilters
{
    /**
     * Page sizes offered by admin lists.
     *
     * @return list<int>
     */
    protected function pageSizes(): array
    {
        return [10, 20, 50];
    }

    /**
     * Validate the shared search, sort, and page size parameters of an admin list.
     *
     * @param  list<string>  $sortable
     * @param  array<string, mixed>  $extraRules
     * @return array<string, mixed>
     */
    protected function listFilters(Request $request, array $sortable, array $extraRules = []): array
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in($sortable)],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', Rule::in($this->pageSizes())],
            ...$extraRules,
        ]);

        $extraFilters = array_fill_keys(array_keys($extraRules), null);

        return [
            ...$extraFilters,
            ...$filters,
            'search' => filled($filters['search'] ?? null) ? trim($filters['search']) : null,
            'sort' => $filters['sort'] ?? null,
            'direction' => $filters['direction'] ?? 'asc',
            'per_page' => (int) ($filters['per_page'] ?? 20),
        ];
    }

    /**
     * Escape a search term for a LIKE pattern.
     */
    protected function likePattern(string $search): string
    {
        return '%'.addcslashes($search, '%_\\').'%';
    }
}
