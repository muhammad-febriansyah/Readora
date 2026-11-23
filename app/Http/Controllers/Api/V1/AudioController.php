<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AudioStatus;
use App\Enums\BookStatus;
use App\Enums\SummaryStatus;
use App\Http\Controllers\Controller;
use App\Models\SummaryAudio;
use App\Models\User;
use App\Services\ContentAccess;
use App\Services\Speech\SummaryAudioStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AudioController extends Controller
{
    /**
     * Stream audio from a short-lived signed link, rechecking access on every request.
     */
    public function show(Request $request, SummaryAudio $audio, ContentAccess $access): BinaryFileResponse
    {
        $audio->load('translation:id,summary_id,status', 'translation.summary:id,book_id', 'translation.summary.book:id,status,access_level');

        $book = $audio->translation->summary->book;
        $reader = $request->filled('reader') ? User::query()->find($request->integer('reader')) : null;
        $disk = Storage::disk(SummaryAudioStorage::DISK);

        abort_unless(
            $audio->status === AudioStatus::Ready
                && $audio->translation->status === SummaryStatus::Published
                && $book->status === BookStatus::Published
                && $access->canReadFull($reader, $book)
                && $audio->file_path !== null
                && $disk->exists($audio->file_path),
            404,
        );

        $response = response()->file($disk->path($audio->file_path), ['Content-Type' => 'audio/mpeg']);
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
