<?php

use App\Enums\ContentLocale;
use App\Enums\SummaryReportCategory;
use App\Enums\SummaryReportStatus;
use App\Models\Book;
use App\Models\Summary;
use App\Models\SummaryChapter;
use App\Models\SummaryReport;
use App\Models\SummaryTranslation;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->withHeader('Accept-Language', 'id'));

function reportedTranslation(string $title = 'Atomic Habits'): SummaryTranslation
{
    $summary = Summary::factory()->for(Book::factory()->create(['title' => $title]))->create(['duration_minutes' => 10]);

    return SummaryTranslation::factory()->for($summary)->create(['locale' => ContentLocale::English]);
}

test('non admins cannot open or close summary reports', function () {
    $report = SummaryReport::factory()->create();
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.summary-reports.index'))->assertForbidden();
    $this->post(route('admin.summary-reports.resolve', $report))->assertForbidden();

    expect($report->refresh()->status)->toBe(SummaryReportStatus::Open);
});

test('admins see reports with the summary version and chapter they point to', function () {
    $translation = reportedTranslation();
    $chapter = SummaryChapter::factory()->for($translation, 'translation')->create(['position' => 2, 'title' => 'Sistem']);
    SummaryReport::factory()->for($translation, 'translation')->create([
        'summary_chapter_id' => $chapter->id,
        'user_id' => User::factory()->create(['name' => 'Rina'])->id,
        'category' => SummaryReportCategory::Inaccurate,
        'message' => 'Angka 37 kali salah.',
    ]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.summary-reports.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/summary-reports/index')
            ->has('reports.data', 1)
            ->where('reports.data.0.book.title', 'Atomic Habits')
            ->where('reports.data.0.summary.duration_minutes', 10)
            ->where('reports.data.0.locale', ['value' => 'en', 'label' => 'English'])
            ->where('reports.data.0.chapter', ['position' => 2, 'title' => 'Sistem'])
            ->where('reports.data.0.category', ['value' => 'inaccurate', 'label' => 'Isi tidak akurat'])
            ->where('reports.data.0.reporter.name', 'Rina')
            ->where('reports.data.0.status', 'open'));
});

test('admins can filter summary reports', function (array $query, string $expectedTitle) {
    SummaryReport::factory()->for(reportedTranslation('Sapiens'), 'translation')->create(['category' => SummaryReportCategory::Audio, 'message' => 'Suara terpotong']);
    SummaryReport::factory()->for(reportedTranslation('Deep Work'), 'translation')->create(['category' => SummaryReportCategory::Typo, 'status' => SummaryReportStatus::Resolved]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.summary-reports.index', $query))
        ->assertInertia(fn (Assert $page) => $page->has('reports.data', 1)->where('reports.data.0.book.title', $expectedTitle));
})->with([
    'status' => [['status' => 'resolved'], 'Deep Work'],
    'category' => [['category' => 'audio'], 'Sapiens'],
    'book title' => [['search' => 'deep'], 'Deep Work'],
    'message' => [['search' => 'terpotong'], 'Sapiens'],
]);

test('admins can close open reports with a note', function (string $routeName, SummaryReportStatus $status, string $toast) {
    $report = SummaryReport::factory()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route($routeName, $report), ['admin_note' => '  Sudah dicek.  '])
        ->assertRedirect()
        ->assertInertiaFlash('toast.message', $toast);

    $report->refresh();

    expect($report->status)->toBe($status)
        ->and($report->admin_note)->toBe('Sudah dicek.')
        ->and($report->resolved_by)->toBe($admin->id)
        ->and($report->resolved_at)->not->toBeNull();
})->with([
    'resolve' => ['admin.summary-reports.resolve', SummaryReportStatus::Resolved, 'Laporan ditandai selesai.'],
    'dismiss' => ['admin.summary-reports.dismiss', SummaryReportStatus::Dismissed, 'Laporan diabaikan.'],
]);

test('closed reports cannot be closed again', function () {
    $firstAdmin = User::factory()->admin()->create();
    $report = SummaryReport::factory()->create(['status' => SummaryReportStatus::Resolved, 'resolved_by' => $firstAdmin->id, 'admin_note' => 'Awal']);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.summary-reports.dismiss', $report), ['admin_note' => 'Ganti'])
        ->assertRedirect()
        ->assertInertiaFlash('toast.message', 'Laporan ini sudah ditutup.');

    $report->refresh();

    expect($report->status)->toBe(SummaryReportStatus::Resolved)->and($report->resolved_by)->toBe($firstAdmin->id)->and($report->admin_note)->toBe('Awal');
});

test('admin notes on closed reports are limited in length', function () {
    $report = SummaryReport::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.summary-reports.resolve', $report), ['admin_note' => str_repeat('a', 1001)])
        ->assertSessionHasErrors(['admin_note' => 'Kolom catatan tidak boleh lebih dari 1000 karakter.']);

    expect($report->refresh()->status)->toBe(SummaryReportStatus::Open);
});
