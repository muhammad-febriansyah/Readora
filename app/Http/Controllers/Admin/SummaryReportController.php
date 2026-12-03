<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SummaryReportCategory;
use App\Enums\SummaryReportStatus;
use App\Http\Controllers\Admin\Concerns\ValidatesListFilters;
use App\Http\Controllers\Controller;
use App\Models\SummaryReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SummaryReportController extends Controller
{
    use ValidatesListFilters;

    /**
     * List reader reports about mistakes in summaries.
     */
    public function index(Request $request): Response
    {
        $filters = $this->listFilters($request, ['created_at'], [
            'status' => ['nullable', Rule::enum(SummaryReportStatus::class)],
            'category' => ['nullable', Rule::enum(SummaryReportCategory::class)],
        ]);

        $reports = SummaryReport::query()
            ->with([
                'user:id,name,email',
                'resolver:id,name',
                'chapter:id,position,title',
                'translation:id,summary_id,locale',
                'translation.summary:id,book_id,duration_minutes',
                'translation.summary.book:id,title',
            ])
            ->when($filters['search'], function ($query, string $search): void {
                $pattern = $this->likePattern($search);

                $query->where(fn ($query) => $query
                    ->where('message', 'like', $pattern)
                    ->orWhereHas('translation.summary.book', fn ($query) => $query->where('title', 'like', $pattern)));
            })
            ->when($filters['status'], fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['category'], fn ($query, string $category) => $query->where('category', $category))
            ->when(
                $filters['sort'],
                fn ($query, string $sort) => $query->orderBy($sort, $filters['direction'])->orderBy('id'),
                fn ($query) => $query->latest()->latest('id'),
            )
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(function (SummaryReport $report): array {
                $summary = $report->translation->summary;

                return [
                    'id' => $report->id,
                    'book' => ['id' => $summary->book->id, 'title' => $summary->book->title],
                    'summary' => ['id' => $summary->id, 'duration_minutes' => $summary->duration_minutes],
                    'locale' => ['value' => $report->translation->locale->value, 'label' => $report->translation->locale->label()],
                    'chapter' => $report->chapter === null ? null : ['position' => $report->chapter->position, 'title' => $report->chapter->title],
                    'category' => ['value' => $report->category->value, 'label' => $report->category->label()],
                    'message' => $report->message,
                    'reporter' => $report->user === null ? null : ['name' => $report->user->name, 'email' => $report->user->email],
                    'status' => $report->status->value,
                    'admin_note' => $report->admin_note,
                    'resolver' => $report->resolver?->name,
                    'created_at' => $report->created_at?->toIso8601String(),
                    'resolved_at' => $report->resolved_at?->toIso8601String(),
                ];
            });

        return Inertia::render('admin/summary-reports/index', [
            'reports' => $reports,
            'filters' => $filters,
            'pageSizes' => $this->pageSizes(),
            'categories' => array_map(
                fn (SummaryReportCategory $category): array => ['value' => $category->value, 'label' => $category->label()],
                SummaryReportCategory::cases(),
            ),
        ]);
    }

    /**
     * Mark a report as fixed.
     */
    public function resolve(Request $request, SummaryReport $report): RedirectResponse
    {
        return $this->close($request, $report, SummaryReportStatus::Resolved, 'Laporan ditandai selesai.');
    }

    /**
     * Close a report without changing the summary.
     */
    public function dismiss(Request $request, SummaryReport $report): RedirectResponse
    {
        return $this->close($request, $report, SummaryReportStatus::Dismissed, 'Laporan diabaikan.');
    }

    private function close(Request $request, SummaryReport $report, SummaryReportStatus $status, string $message): RedirectResponse
    {
        $validated = $request->validate(['admin_note' => ['nullable', 'string', 'max:1000']], attributes: ['admin_note' => 'catatan']);

        if ($report->status !== SummaryReportStatus::Open) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Laporan ini sudah ditutup.']);

            return back();
        }

        $report->update([
            'status' => $status,
            'admin_note' => filled($validated['admin_note'] ?? null) ? trim($validated['admin_note']) : null,
            'resolved_by' => $request->user()->id,
            'resolved_at' => now(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
