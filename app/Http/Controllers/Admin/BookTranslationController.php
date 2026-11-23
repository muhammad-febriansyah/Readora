<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentLocale;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\SummaryTranslation;
use App\Services\Speech\SummaryAudioStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class BookTranslationController extends Controller
{
    /**
     * Remove one language of a book, including its summaries in that language.
     */
    public function destroy(Book $book, ContentLocale $locale, SummaryAudioStorage $audioStorage): RedirectResponse
    {
        $translation = $book->translations()->where('locale', $locale)->firstOrFail();

        if ($book->translations()->count() === 1) {
            throw ValidationException::withMessages(['translations' => 'Buku harus punya minimal satu bahasa.']);
        }

        $summaryTranslations = fn () => SummaryTranslation::query()
            ->where('locale', $locale)
            ->whereHas('summary', fn ($query) => $query->whereBelongsTo($book));
        $audioPaths = $audioStorage->pathsFor($summaryTranslations());

        DB::transaction(function () use ($summaryTranslations, $translation): void {
            $summaryTranslations()->delete();
            $translation->delete();
        });

        $audioStorage->delete($audioPaths);
        $book->unpublishIfEmpty();

        Inertia::flash('toast', ['type' => 'success', 'message' => "Bahasa {$locale->label()} dihapus."]);

        return to_route('admin.books.edit', $book);
    }
}
