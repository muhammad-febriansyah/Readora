<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\SummaryReportCategory;
use App\Enums\SummaryReportStatus;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Summary;
use App\Models\SummaryReport;
use App\Services\ContentLocaleResolver;
use App\Services\ReadableBooks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SummaryReportController extends Controller
{
    /**
     * Report a mistake in the summary version the reader is viewing (resolved from Accept-Language).
     */
    public function store(Request $request, Book $book, Summary $summary, ContentLocaleResolver $locales, ReadableBooks $readableBooks): JsonResponse
    {
        abort_unless($readableBooks->canOpen($book), 404);

        $translation = $summary->translations()
            ->tap(fn ($query) => $readableBooks->onlyOpenTranslations($query, $locales->resolve($request)))
            ->firstOrFail(['id', 'summary_id']);

        $validated = $request->validate([
            'category' => ['required', Rule::enum(SummaryReportCategory::class)],
            'chapter_id' => ['nullable', 'integer', Rule::exists('summary_chapters', 'id')->where('summary_translation_id', $translation->id)],
            'message' => ['nullable', 'required_if:category,'.SummaryReportCategory::Other->value, 'string', 'min:5', 'max:1000'],
        ], [
            'category.enum' => __('Pilih kategori laporan yang tersedia.'),
            'chapter_id.exists' => __('Bab tidak ditemukan di ringkasan ini.'),
            'message.required_if' => __('Tulis pesan untuk laporan kategori Lainnya.'),
        ], ['category' => __('kategori'), 'chapter_id' => __('bab'), 'message' => __('pesan')]);

        $report = SummaryReport::query()->firstOrCreate(
            [
                'summary_translation_id' => $translation->id,
                'summary_chapter_id' => $validated['chapter_id'] ?? null,
                'user_id' => $request->user()->id,
                'category' => $validated['category'],
                'status' => SummaryReportStatus::Open,
            ],
            ['message' => isset($validated['message']) ? trim($validated['message']) : null],
        );

        return response()->json(['message' => __('Laporan diterima. Terima kasih sudah membantu.')], $report->wasRecentlyCreated ? 201 : 200);
    }
}
