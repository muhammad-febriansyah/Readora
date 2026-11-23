<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSummaryRequest;
use App\Models\Book;
use App\Models\Summary;
use App\Models\SummaryTranslation;
use App\Services\Speech\SummaryAudioStorage;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class SummaryController extends Controller
{
    /**
     * Add a duration version to a book.
     */
    public function store(StoreSummaryRequest $request, Book $book): RedirectResponse
    {
        $book->summaries()->create(['duration_minutes' => $request->integer('duration_minutes')]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Durasi ditambahkan.']);

        return to_route('admin.books.edit', $book);
    }

    /**
     * Delete a duration version with all of its languages.
     */
    public function destroy(Book $book, Summary $summary, SummaryAudioStorage $audioStorage): RedirectResponse
    {
        $audioPaths = $audioStorage->pathsFor(SummaryTranslation::query()->whereBelongsTo($summary));

        $summary->delete();
        $audioStorage->delete($audioPaths);
        $book->unpublishIfEmpty();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Durasi dihapus.']);

        return to_route('admin.books.edit', $book);
    }
}
