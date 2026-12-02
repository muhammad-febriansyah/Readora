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
use Illuminate\Support\Str;

class DeepDiveController extends Controller
{
    /**
     * Read a book's published Deep Dive. Members only, including on free books, and never charged.
     */
    public function show(Request $request, Book $book, ContentLocaleResolver $locales): JsonResponse
    {
        return $this->reportResponse($book, $this->readableReport($request, $book, $locales));
    }

    /**
     * Kept for app versions that unlocked a Deep Dive first. Reading is free now, so this only returns it.
     */
    public function unlock(Request $request, Book $book, ContentLocaleResolver $locales): JsonResponse
    {
        return $this->show($request, $book, $locales);
    }

    private function readableReport(Request $request, Book $book, ContentLocaleResolver $locales): DeepDiveReport
    {
        abort_unless($book->status === BookStatus::Published, 404);

        $report = DeepDiveReport::query()
            ->where('book_id', $book->id)
            ->where('locale', $locales->resolve($request))
            ->where('status', DeepDiveStatus::Published)
            ->firstOrFail(['id', 'locale', 'content', 'published_at']);

        $user = $request->user();

        abort_unless($user->isAdmin() || $user->hasActiveMembership(), 403, __('Deep Dive khusus member.'));

        return $report;
    }

    private function reportResponse(Book $book, DeepDiveReport $report): JsonResponse
    {
        return response()->json(['data' => [
            'id' => $report->id,
            'book_slug' => $book->slug,
            'locale' => $report->locale->value,
            'content' => $report->content,
            // Written in Markdown. Raw HTML in it is dropped, so the app can show it safely.
            'content_html' => Str::markdown($report->content, ['html_input' => 'strip', 'allow_unsafe_links' => false]),
            'is_ai_generated' => true,
            'published_at' => $report->published_at?->toIso8601String(),
        ]]);
    }
}
