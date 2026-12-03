<?php

use App\Http\Controllers\Admin\AdminActivityController;
use App\Http\Controllers\Admin\AffiliateController;
use App\Http\Controllers\Admin\AiMessageReportController;
use App\Http\Controllers\Admin\AiTokenCostController;
use App\Http\Controllers\Admin\AiTopUpPackageController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AppScreenshotController;
use App\Http\Controllers\Admin\AuthorController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BookController;
use App\Http\Controllers\Admin\BookSetupController;
use App\Http\Controllers\Admin\BookTranslationController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CommentController;
use App\Http\Controllers\Admin\ContentImageController;
use App\Http\Controllers\Admin\ContentPageController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\DeepDiveController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\MembershipPlanController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\RefundRequestController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\SubCategoryController;
use App\Http\Controllers\Admin\SummaryAudioController;
use App\Http\Controllers\Admin\SummaryClosingController;
use App\Http\Controllers\Admin\SummaryController;
use App\Http\Controllers\Admin\SummaryDraftController;
use App\Http\Controllers\Admin\SummaryLibraryController;
use App\Http\Controllers\Admin\SummaryReportController;
use App\Http\Controllers\Admin\SummaryTranslationController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\TransactionReportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserMembershipController;
use App\Http\Controllers\Admin\VoiceSampleController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\BookContentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentReturnController;
use App\Http\Middleware\LogAdminActivity;
use App\Http\Middleware\SetPublicLocale;
use Illuminate\Support\Facades\Route;

Route::middleware(SetPublicLocale::class)->group(function () {
    Route::get('/', LandingController::class)->name('home');
    Route::get('blog', [BlogController::class, 'index'])->name('blog.index');
    Route::get('blog/{slug}', [BlogController::class, 'show'])->name('blog.show');
    Route::get('halaman/{slug}', PageController::class)->name('pages.show');
});

// The crawled book catalog, only while developing.
Route::get('katalog', HomeController::class)->name('catalog');
// SingaPay sends the payer here after paying; the page only leads back to the app.
Route::get('bayar/selesai/{order}', PaymentReturnController::class)->whereNumber('order')->name('payment.return');
Route::get('books/{slug}/content', BookContentController::class)->name('books.content');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
});

Route::middleware(['auth', 'verified', 'admin', LogAdminActivity::class])->prefix('admin')->name('admin.')->group(function () {
    Route::redirect('settings', '/admin/settings/general')->name('settings.index');
    Route::get('analytics', [AnalyticsController::class, 'overview'])->name('analytics.overview');
    Route::get('analytics/books', [AnalyticsController::class, 'books'])->name('analytics.books');
    Route::get('analytics/search', [AnalyticsController::class, 'search'])->name('analytics.search');
    Route::get('analytics/locations', [AnalyticsController::class, 'locations'])->name('analytics.locations');
    Route::get('reports/transactions', [TransactionReportController::class, 'index'])->name('reports.transactions');
    Route::get('reports/transactions/export', [TransactionReportController::class, 'export'])->name('reports.transactions.export');
    Route::get('activity', [AdminActivityController::class, 'index'])->name('activity.index');
    Route::get('settings/{group}', [SiteSettingController::class, 'edit'])->name('settings.edit');
    Route::post('settings/{group}', [SiteSettingController::class, 'update'])->name('settings.update');

    Route::resource('categories', CategoryController::class)->except('show');
    Route::scopeBindings()->prefix('categories/{category}/sub-categories')->name('categories.sub-categories.')->group(function () {
        Route::post('/', [SubCategoryController::class, 'store'])->name('store');
        Route::put('{sub_category}', [SubCategoryController::class, 'update'])->name('update');
        Route::delete('{sub_category}', [SubCategoryController::class, 'destroy'])->name('destroy');
    });

    Route::resource('authors', AuthorController::class)->except('show');

    Route::resource('users', UserController::class);
    Route::post('users/{user}/deactivate', [UserController::class, 'deactivate'])->name('users.deactivate');
    Route::post('users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');
    Route::scopeBindings()->prefix('users/{user}/memberships')->name('users.memberships.')->group(function () {
        Route::post('/', [UserMembershipController::class, 'store'])->name('store');
        Route::put('{membership}', [UserMembershipController::class, 'update'])->name('update');
        Route::post('{membership}/revoke', [UserMembershipController::class, 'revoke'])->name('revoke');
    });

    Route::resource('plans', MembershipPlanController::class)->except('show');
    Route::resource('ai-top-ups', AiTopUpPackageController::class)->except('show')->parameters(['ai-top-ups' => 'aiTopUpPackage']);
    Route::get('ai-token-costs', [AiTokenCostController::class, 'edit'])->name('ai-token-costs.edit');
    Route::get('voice-samples', [VoiceSampleController::class, 'index'])->name('voice-samples.index');
    Route::get('voice-samples/{locale}/{voice}/{style}', [VoiceSampleController::class, 'show'])->name('voice-samples.show');
    Route::post('voice-samples/default', [VoiceSampleController::class, 'setDefault'])->name('voice-samples.default');
    Route::put('ai-token-costs', [AiTokenCostController::class, 'update'])->name('ai-token-costs.update');
    Route::resource('coupons', CouponController::class)->except('show');
    Route::resource('orders', OrderController::class)->only(['index', 'show']);
    Route::get('refunds', [RefundRequestController::class, 'index'])->name('refunds.index');
    Route::post('refunds/{refund}/approve', [RefundRequestController::class, 'approve'])->name('refunds.approve');
    Route::post('refunds/{refund}/reject', [RefundRequestController::class, 'reject'])->name('refunds.reject');

    Route::get('affiliates', [AffiliateController::class, 'index'])->name('affiliates.index');
    Route::put('affiliates/commission', [AffiliateController::class, 'updateCommission'])->name('affiliates.commission.update');
    Route::put('affiliates/{affiliate}', [AffiliateController::class, 'update'])->name('affiliates.update');
    Route::get('withdrawals', [AffiliateController::class, 'withdrawals'])->name('withdrawals.index');
    Route::post('withdrawals/{withdrawal}/resolve', [AffiliateController::class, 'resolveWithdrawal'])->name('withdrawals.resolve');

    Route::resource('banners', BannerController::class)->except('show');
    Route::resource('testimonials', TestimonialController::class)->except('show');
    Route::resource('app-screenshots', AppScreenshotController::class)->except('show');
    Route::resource('faqs', FaqController::class)->except('show');
    Route::resource('announcements', AnnouncementController::class)->only(['index', 'store', 'destroy']);
    Route::get('ai-reports', [AiMessageReportController::class, 'index'])->name('ai-reports.index');
    Route::delete('ai-reports/{report}', [AiMessageReportController::class, 'destroy'])->name('ai-reports.destroy');

    Route::get('comments', [CommentController::class, 'index'])->name('comments.index');
    Route::post('comments/{comment}/toggle', [CommentController::class, 'toggle'])->name('comments.toggle');
    Route::post('comments/{comment}/photos/approve', [CommentController::class, 'approvePhotos'])->name('comments.photos.approve');
    Route::delete('comments/{comment}/photos', [CommentController::class, 'destroyPhotos'])->name('comments.photos.destroy');
    Route::delete('comments/{comment}/reports', [CommentController::class, 'dismissReports'])->name('comments.reports.destroy');
    Route::delete('comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
    Route::get('summary-reports', [SummaryReportController::class, 'index'])->name('summary-reports.index');
    Route::post('summary-reports/{report}/resolve', [SummaryReportController::class, 'resolve'])->name('summary-reports.resolve');
    Route::post('summary-reports/{report}/dismiss', [SummaryReportController::class, 'dismiss'])->name('summary-reports.dismiss');

    Route::post('content/images', ContentImageController::class)->middleware('throttle:30,1')->name('content.images.store');

    Route::prefix('content/{type}')->name('content.')->group(function () {
        Route::get('/', [ContentPageController::class, 'index'])->name('index');
        Route::get('create', [ContentPageController::class, 'create'])->name('create');
        Route::post('/', [ContentPageController::class, 'store'])->name('store');
        Route::get('{contentPage}', [ContentPageController::class, 'show'])->name('show');
        Route::get('{contentPage}/edit', [ContentPageController::class, 'edit'])->name('edit');
        Route::put('{contentPage}', [ContentPageController::class, 'update'])->name('update');
        Route::delete('{contentPage}', [ContentPageController::class, 'destroy'])->name('destroy');
    });

    Route::get('summaries', [SummaryLibraryController::class, 'index'])->name('summaries.index');
    Route::delete('summaries', [SummaryLibraryController::class, 'destroy'])->name('summaries.destroy');
    Route::post('summaries/publish', [SummaryLibraryController::class, 'publish'])->name('summaries.publish');
    Route::get('books/lookup', [BookController::class, 'lookup'])->name('books.lookup');
    Route::get('books/{book}/setup', [BookSetupController::class, 'show'])->name('books.setup');
    Route::post('books/{book}/setup', [BookSetupController::class, 'store'])->middleware('throttle:10,1')->name('books.setup.store');
    Route::resource('books', BookController::class)->except('show');
    Route::delete('books/{book}/translations/{locale}', [BookTranslationController::class, 'destroy'])->name('books.translations.destroy');
    Route::post('books/{book}/deep-dives/{locale}', [DeepDiveController::class, 'store'])->middleware('throttle:10,1')->name('books.deep-dives.store');
    Route::put('books/{book}/deep-dives/{locale}', [DeepDiveController::class, 'update'])->name('books.deep-dives.update');

    Route::scopeBindings()->prefix('books/{book}/summaries')->name('books.summaries.')->group(function () {
        Route::post('/', [SummaryController::class, 'store'])->name('store');
        Route::delete('{summary}', [SummaryController::class, 'destroy'])->name('destroy');
        Route::get('{summary}/{locale}', [SummaryTranslationController::class, 'edit'])->name('translations.edit');
        Route::put('{summary}/{locale}', [SummaryTranslationController::class, 'update'])->name('translations.update');
        Route::delete('{summary}/{locale}', [SummaryTranslationController::class, 'destroy'])->name('translations.destroy');
        Route::post('{summary}/{locale}/audio', [SummaryAudioController::class, 'store'])->middleware('throttle:10,1')->name('translations.audio.store');
        Route::get('{summary}/{locale}/audio', [SummaryAudioController::class, 'show'])->name('translations.audio.show');
        Route::post('{summary}/{locale}/draft', [SummaryDraftController::class, 'store'])->middleware('throttle:10,1')->name('translations.draft.store');
        Route::delete('{summary}/{locale}/draft', [SummaryDraftController::class, 'destroy'])->name('translations.draft.destroy');
        Route::post('{summary}/{locale}/closing', [SummaryClosingController::class, 'store'])->middleware('throttle:10,1')->name('translations.closing.store');
    });
});

require __DIR__.'/settings.php';
