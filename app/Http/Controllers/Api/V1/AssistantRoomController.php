<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\BookResource;
use App\Models\Book;
use App\Models\SummaryChapter;
use App\Services\Ai\AssistantContextBuilder;
use App\Services\Ai\LibbiMessages;
use App\Services\ContentLocaleResolver;
use App\Services\CoverColor;
use App\Services\ReadableBooks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The room in which a member and Libbi talk about one book.
 */
class AssistantRoomController extends Controller
{
    public function __invoke(
        Request $request,
        Book $book,
        ReadableBooks $readableBooks,
        ContentLocaleResolver $locales,
        AssistantContextBuilder $context,
        LibbiMessages $messages,
        CoverColor $coverColor,
    ): JsonResponse {
        abort_unless($readableBooks->canOpen($book), 404);

        $locale = $locales->resolve($request);
        $room = $request->user()->aiConversations()->where('book_id', $book->id)->latest('updated_at')->latest('id')->first();
        $book->load($readableBooks->listRelations($locale));

        return response()->json(['data' => [
            'conversation_id' => $room?->id,
            'book' => [...(new BookResource($book))->resolve($request), 'cover_color' => $coverColor->of($book->cover_image_path)],
            'chapters' => $context->chapters($book, $locale)->map(fn (SummaryChapter $chapter): array => [
                'id' => $chapter->id,
                'position' => $chapter->position,
                'title' => $chapter->title,
            ])->values(),
            'messages' => $room === null ? [] : $messages->latest($room, $request),
        ]]);
    }
}
