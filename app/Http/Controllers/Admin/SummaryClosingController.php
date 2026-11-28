<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Ai\GenerateSummaryClosingAction;
use App\Enums\ContentLocale;
use App\Enums\SummaryWritingStyle;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Summary;
use App\Repositories\SettingRepository;
use App\Services\Ai\TextGenerationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Writes the key points and closing reflection with AI from the chapters in the editor, without saving them.
 */
class SummaryClosingController extends Controller
{
    public function store(Request $request, Book $book, Summary $summary, ContentLocale $locale, SettingRepository $settings, GenerateSummaryClosingAction $generateClosing): JsonResponse
    {
        $book->translations()->where('locale', $locale)->firstOrFail();

        $validated = $request->validate([
            'chapters' => ['required', 'array', 'min:1', 'max:50'],
            'chapters.*.title' => ['required', 'string', 'max:255'],
            'chapters.*.content' => ['required', 'string', 'max:50000'],
            'style' => ['nullable', Rule::enum(SummaryWritingStyle::class)],
        ], [
            'chapters.required' => 'Tulis bab dulu sebelum membuat poin utama dan refleksi.',
            'chapters.*.title.required' => 'Isi judul semua bab dulu.',
            'chapters.*.content.required' => 'Isi semua bab dulu.',
        ]);

        if ($settings->openAiApiKey() === null) {
            throw ValidationException::withMessages(['closing' => 'Isi OPENAI_API_KEY di file .env dulu.']);
        }

        try {
            $closing = $generateClosing->handle(
                $summary,
                $locale,
                $validated['chapters'],
                isset($validated['style']) ? SummaryWritingStyle::from($validated['style']) : null,
            );
        } catch (TextGenerationException $exception) {
            throw ValidationException::withMessages(['closing' => $exception->getMessage()]);
        }

        return response()->json($closing);
    }
}
