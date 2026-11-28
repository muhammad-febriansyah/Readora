<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ValidatesListFilters;
use App\Http\Controllers\Controller;
use App\Models\BookComment;
use App\Models\CommentReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CommentController extends Controller
{
    use ValidatesListFilters;

    /**
     * Number of most recent reports shown per comment in the list.
     */
    private const REPORT_PREVIEW_LIMIT = 3;

    /**
     * List comments for moderation.
     */
    public function index(Request $request): Response
    {
        $filters = $this->listFilters($request, ['created_at', 'reports_count'], [
            'state' => ['nullable', Rule::in(['reported', 'visible', 'hidden'])],
        ]);

        $comments = BookComment::query()
            ->with([
                'user:id,name,email',
                'book:id,title',
                'reports' => fn ($query) => $query->with('user:id,name')->latest()->latest('id')->limit(self::REPORT_PREVIEW_LIMIT),
            ])
            ->withCount('reports')
            ->when($filters['search'], fn ($query, string $search) => $query->whereLike('body', $this->likePattern($search)))
            ->when($filters['state'] === 'reported', fn ($query) => $query->where('is_hidden', false)->has('reports'))
            ->when($filters['state'] === 'visible', fn ($query) => $query->where('is_hidden', false))
            ->when($filters['state'] === 'hidden', fn ($query) => $query->where('is_hidden', true))
            ->when(
                $filters['sort'],
                fn ($query, string $sort) => $query->orderBy($sort, $filters['direction'])->orderBy('id'),
                fn ($query) => $query->latest()->latest('id'),
            )
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (BookComment $comment): array => [
                'id' => $comment->id,
                'body' => $comment->body,
                'book' => ['id' => $comment->book->id, 'title' => $comment->book->title],
                'author' => ['id' => $comment->user->id, 'name' => $comment->user->name, 'email' => $comment->user->email],
                'is_hidden' => $comment->is_hidden,
                'reports_count' => (int) $comment->getAttribute('reports_count'),
                'reports' => $comment->reports->map(fn (CommentReport $report): array => [
                    'id' => $report->id,
                    'reason' => $report->reason,
                    'reporter' => $report->user?->name,
                    'created_at' => $report->created_at?->toIso8601String(),
                ])->all(),
                'created_at' => $comment->created_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/comments/index', ['comments' => $comments, 'filters' => $filters, 'pageSizes' => $this->pageSizes()]);
    }

    /**
     * Hide or restore a comment.
     */
    public function toggle(BookComment $comment): RedirectResponse
    {
        $comment->update(['is_hidden' => ! $comment->is_hidden]);

        if (! $comment->is_hidden) {
            $comment->reports()->delete();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $comment->is_hidden ? 'Komentar disembunyikan.' : 'Komentar ditampilkan.']);

        return back();
    }

    /**
     * Dismiss every report on a comment and keep it visible.
     */
    public function dismissReports(BookComment $comment): RedirectResponse
    {
        $dismissed = $comment->reports()->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => $dismissed > 0 ? 'Laporan diabaikan.' : 'Tidak ada laporan untuk diabaikan.']);

        return back();
    }

    /**
     * Delete a comment.
     */
    public function destroy(BookComment $comment): RedirectResponse
    {
        $comment->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Komentar dihapus.']);

        return back();
    }
}
