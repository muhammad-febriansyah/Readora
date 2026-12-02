<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Ai\UnlockDeepDiveAction;
use App\Enums\AiFeature;
use App\Enums\BookStatus;
use App\Enums\DeepDiveStatus;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\DeepDiveReport;
use App\Models\User;
use App\Services\Ai\AiTokenCosts;
use App\Services\Ai\AiTokenWallet;
use App\Services\Ai\InsufficientAiTokensException;
use App\Services\ContentLocaleResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DeepDiveController extends Controller
{
    public function __construct(
        private UnlockDeepDiveAction $unlock,
        private AiTokenCosts $tokenCosts,
        private AiTokenWallet $wallet,
    ) {}

    /**
     * Read a book's published Deep Dive. Members only, including on free books. Reading never takes tokens by itself.
     */
    public function show(Request $request, Book $book, ContentLocaleResolver $locales): JsonResponse
    {
        $report = $this->readableReport($request, $book, $locales);

        if (! $this->unlock->isOpen($request->user(), $report)) {
            return $this->paymentRequired($request->user(), 'deep_dive_locked', __('Buka Deep Dive ini dengan token.'));
        }

        return $this->reportResponse($book, $report);
    }

    /**
     * Spend tokens once to open a Deep Dive, then return it.
     */
    public function unlock(Request $request, Book $book, ContentLocaleResolver $locales): JsonResponse
    {
        $report = $this->readableReport($request, $book, $locales);

        if (! $this->unlock->isOpen($request->user(), $report)) {
            try {
                $this->unlock->handle($request->user(), $report);
            } catch (InsufficientAiTokensException) {
                return $this->paymentRequired($request->user(), 'insufficient_tokens', __('Token tidak cukup.'));
            }
        }

        return $this->reportResponse($book, $report);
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

    private function paymentRequired(User $user, string $code, string $message): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'code' => $code,
            'token_cost' => $this->tokenCosts->for(AiFeature::DeepDive),
            'token_balance' => $this->wallet->balance($user->id),
        ], 402);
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
