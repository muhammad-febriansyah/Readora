<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\BookResource;
use App\Models\User;
use App\Services\ContentLocaleResolver;
use App\Services\ReadableBooks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class InterestController extends Controller
{
    /**
     * Enough to describe a reader without making recommendations meaningless.
     */
    private const int MAX_INTERESTS = 20;

    /**
     * Two rows of covers on the interests page.
     */
    private const int PREVIEW_SIZE = 8;

    public function __construct(private ReadableBooks $readableBooks) {}

    /**
     * The categories the member is interested in.
     */
    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->categoryIds($request->user())]);
    }

    /**
     * Replace the member's interests. An empty list clears them.
     */
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_ids' => ['present', 'array', 'list', 'max:'.self::MAX_INTERESTS],
            'category_ids.*' => ['integer', 'distinct', Rule::exists('categories', 'id')],
        ]);

        $request->user()->interests()->sync($validated['category_ids']);

        return response()->json(['data' => $this->categoryIds($request->user())]);
    }

    /**
     * Unfinished books from the chosen categories, taking turns so each one shows.
     */
    public function preview(Request $request, ContentLocaleResolver $locales): AnonymousResourceCollection
    {
        $request->validate([
            'category_ids' => ['required', 'array', 'list', 'max:'.self::MAX_INTERESTS],
            'category_ids.*' => ['integer', 'distinct'],
        ]);
        $categoryIds = array_values(array_map(intval(...), $request->array('category_ids')));
        $locale = $locales->resolve($request);

        // The same order the home page recommends in, so the preview is what the reader gets.
        $books = $this->readableBooks
            ->inTurns($request->user(), $locale, $categoryIds)
            ->limit(self::PREVIEW_SIZE)
            ->get();

        return BookResource::collection($books)->additional(['locale' => $locale->value]);
    }

    /**
     * @return list<int>
     */
    private function categoryIds(User $user): array
    {
        return array_values($user->interests()->orderBy('categories.id')->pluck('categories.id')->all());
    }
}
