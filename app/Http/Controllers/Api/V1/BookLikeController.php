<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\BookResource;
use App\Models\Book;
use App\Models\BookLike;
use App\Services\ContentLocaleResolver;
use App\Services\ReadableBooks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BookLikeController extends Controller
{
    public function __construct(private ReadableBooks $readableBooks) {}

    /**
     * Books the member loves, latest first.
     */
    public function index(Request $request, ContentLocaleResolver $locales): AnonymousResourceCollection
    {
        $books = Book::query()
            ->select(['books.id', 'slug', 'title', 'category_id', 'sub_category_id', 'cover_image_path', 'rating', 'rating_count', 'is_featured', 'is_popular', 'tier', 'access_level'])
            ->join('book_likes', 'book_likes.book_id', '=', 'books.id')
            ->where('book_likes.user_id', $request->user()->id)
            ->tap(fn ($query) => $this->readableBooks->onlyPublished($query))
            ->with($this->readableBooks->listRelations($locales->resolve($request)))
            ->orderByDesc('book_likes.created_at')
            ->orderByDesc('book_likes.id')
            ->paginate(20);

        return BookResource::collection($books);
    }

    /**
     * Love a book.
     */
    public function store(Request $request, Book $book): JsonResponse
    {
        abort_unless($this->readableBooks->canOpen($book), 404);

        BookLike::query()->firstOrCreate(['user_id' => $request->user()->id, 'book_id' => $book->id]);

        return $this->state($book, true);
    }

    /**
     * No longer love a book.
     */
    public function destroy(Request $request, Book $book): JsonResponse
    {
        BookLike::query()->where('user_id', $request->user()->id)->where('book_id', $book->id)->delete();

        return $this->state($book, false);
    }

    private function state(Book $book, bool $isLiked): JsonResponse
    {
        return response()->json(['data' => ['is_liked' => $isLiked, 'likes_count' => BookLike::query()->where('book_id', $book->id)->count()]]);
    }
}
