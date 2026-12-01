<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\BookResource;
use App\Http\Resources\V1\ReadingProgressResource;
use App\Models\Book;
use App\Models\BookLike;
use App\Models\ReadingProgress;
use App\Models\SavedBook;
use App\Models\Summary;
use App\Models\SummaryChapter;
use App\Services\ContentAccess;
use App\Services\ContentLocaleResolver;
use App\Services\CoverColor;
use App\Services\HtmlSanitizer;
use App\Services\ReadableBooks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class SummaryController extends Controller
{
    public function __construct(private ReadableBooks $readableBooks, private CoverColor $coverColor) {}

    private const int AUDIO_URL_MINUTES = 30;

    private const int PREVIEW_CHAPTERS = 1;

    /**
     * Read a summary. Locked books only receive the preview chapter and no audio.
     */
    public function show(Request $request, Book $book, Summary $summary, ContentLocaleResolver $locales, ContentAccess $access): JsonResponse
    {
        abort_unless($this->readableBooks->canOpen($book), 404);

        $locale = $locales->resolve($request);
        $translation = $summary->translations()
            ->with('audio:id,summary_translation_id,status,file_path,duration_seconds')
            ->tap(fn ($query) => $this->readableBooks->onlyOpenTranslations($query, $locale))
            ->firstOrFail(['id', 'summary_id', 'locale', 'status', 'word_count', 'key_points', 'reflection', 'reflection_audio_start_seconds']);

        $user = $request->user('sanctum');
        $canReadFull = $access->canReadFull($user, $book);
        $chaptersCount = $translation->chapters()->count();
        $chapters = $translation->chapters()
            ->when(! $canReadFull, fn ($query) => $query->limit(self::PREVIEW_CHAPTERS))
            ->get(['id', 'summary_translation_id', 'position', 'title', 'content', 'audio_start_seconds']);
        $audio = $translation->audio;
        $progress = $user === null ? null : ReadingProgress::query()
            ->where('user_id', $user->id)
            ->where('summary_translation_id', $translation->id)
            ->first();
        $hasPlayableAudio = $canReadFull && $this->readableBooks->isPlayable($audio);
        $book->load($this->readableBooks->listRelations($locale));

        return response()->json(['data' => [
            'id' => $summary->id,
            'book_slug' => $book->slug,
            'book' => [
                ...(new BookResource($book))->toArray($request),
                'cover_color' => $this->coverColor->of($book->cover_image_path),
                'is_saved' => $user !== null && SavedBook::query()->where('user_id', $user->id)->where('book_id', $book->id)->exists(),
                'is_liked' => $user !== null && BookLike::query()->where('user_id', $user->id)->where('book_id', $book->id)->exists(),
            ],
            'duration_minutes' => $summary->duration_minutes,
            'locale' => $locale->value,
            'word_count' => $translation->word_count,
            'is_preview' => ! $canReadFull,
            'chapters_count' => $chaptersCount,
            'locked_chapters_count' => max(0, $chaptersCount - $chapters->count()),
            'progress' => $progress === null ? null : (new ReadingProgressResource($progress))->toArray($request),
            'key_points' => $translation->key_points ?? [],
            'reflection' => $canReadFull ? $translation->reflection : null,
            'reflection_text' => $canReadFull && $translation->reflection !== null ? HtmlSanitizer::toPlainText($translation->reflection) : null,
            'reflection_audio_start_seconds' => $hasPlayableAudio ? $translation->reflection_audio_start_seconds : null,
            'chapters' => $chapters->map(fn (SummaryChapter $chapter): array => [
                'id' => $chapter->id,
                'position' => $chapter->position,
                'title' => $chapter->title,
                'content' => $chapter->content,
                'content_text' => $chapter->plainText(),
                'audio_start_seconds' => $hasPlayableAudio ? $chapter->audio_start_seconds : null,
            ])->values(),
            'audio' => $hasPlayableAudio ? [
                'url' => URL::temporarySignedRoute('api.v1.audio.show', now()->addMinutes(self::AUDIO_URL_MINUTES), array_filter([
                    'audio' => $audio->id,
                    'reader' => $user?->id,
                ])),
                'duration_seconds' => $audio->duration_seconds,
                'expires_in_seconds' => self::AUDIO_URL_MINUTES * 60,
                'is_ai_generated' => true,
            ] : null,
        ]]);
    }
}
