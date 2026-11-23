<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BookStatus;
use App\Enums\DeepDiveStatus;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\DeepDiveReport;
use App\Services\ContentLocaleResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeepDiveController extends Controller
{
    /**
     * Read a book's published Deep Dive. Members only, including on free books.
     */
    public function show(Request $request, Book $book, ContentLocaleResolver $locales): JsonResponse
    {
        abort_unless($book->status === BookStatus::Published, 404);

        $locale = $locales->resolve($request);
        $report = DeepDiveReport::query()
            ->where('book_id', $book->id)
            ->where('locale', $locale)
            ->where('status', DeepDiveStatus::Published)
            ->firstOrFail(['id', 'locale', 'content', 'published_at']);

        $user = $request->user();

        abort_unless($user->isAdmin() || $user->hasActiveMembership(), 403, 'Deep Dive khusus member.');

        return response()->json(['data' => [
            'id' => $report->id,
            'book_slug' => $book->slug,
            'locale' => $report->locale->value,
            'content' => $report->content,
            'is_ai_generated' => true,
            'published_at' => $report->published_at?->toIso8601String(),
        ]]);
    }
}
