<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ValidatesListFilters;
use App\Http\Controllers\Controller;
use App\Models\AiMessage;
use App\Models\AiMessageReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AiMessageReportController extends Controller
{
    use ValidatesListFilters;

    /**
     * List answers of Libbi that members reported. Only the reported exchange is shown, not the whole room.
     */
    public function index(Request $request): Response
    {
        $filters = $this->listFilters($request, ['created_at'], [
            'reason' => ['nullable', Rule::in(AiMessageReport::REASONS)],
        ]);

        $reports = AiMessageReport::query()
            ->with(['user:id,name', 'message:id,ai_conversation_id,content', 'message.conversation:id,book_id', 'message.conversation.book:id,title'])
            ->when($filters['search'], fn ($query, string $search) => $query->whereRelation('message', 'content', 'like', $this->likePattern($search)))
            ->when($filters['reason'], fn ($query, string $reason) => $query->where('reason', $reason))
            ->when(
                $filters['sort'],
                fn ($query, string $sort) => $query->orderBy($sort, $filters['direction'])->orderBy('id'),
                fn ($query) => $query->latest()->latest('id'),
            )
            ->paginate($filters['per_page'])
            ->withQueryString();

        $questions = $this->questions($reports->getCollection()->pluck('message')->all());

        return Inertia::render('admin/ai-reports/index', [
            'reports' => $reports->through(fn (AiMessageReport $report): array => [
                'id' => $report->id,
                'reason' => $report->reason,
                'note' => $report->note,
                'question' => $questions[$report->ai_message_id] ?? null,
                'answer' => $report->message->content,
                'book' => $report->message->conversation->book?->only(['id', 'title']),
                'reporter' => $report->user->only(['id', 'name']),
                'created_at' => $report->created_at?->toIso8601String(),
            ]),
            'filters' => $filters,
            'pageSizes' => $this->pageSizes(),
        ]);
    }

    /**
     * Close a report.
     */
    public function destroy(AiMessageReport $report): RedirectResponse
    {
        $report->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Laporan ditutup.']);

        return back();
    }

    /**
     * What each reported answer replied to.
     *
     * @param  array<int, AiMessage>  $answers
     * @return array<int, string>
     */
    private function questions(array $answers): array
    {
        $questions = [];

        foreach ($answers as $answer) {
            $questions[$answer->id] = AiMessage::query()
                ->where('ai_conversation_id', $answer->ai_conversation_id)
                ->where('role', 'user')
                ->where('id', '<', $answer->id)
                ->latest('id')
                ->value('content');
        }

        return array_filter($questions);
    }
}
