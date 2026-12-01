<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InterestController extends Controller
{
    /**
     * Enough to describe a reader without making recommendations meaningless.
     */
    private const int MAX_INTERESTS = 20;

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
     * @return list<int>
     */
    private function categoryIds(User $user): array
    {
        return array_values($user->interests()->orderBy('categories.id')->pluck('categories.id')->all());
    }
}
