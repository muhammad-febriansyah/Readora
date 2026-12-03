<?php

use App\Http\Controllers\Api\V1\ActivityController;
use App\Http\Controllers\Api\V1\AffiliateController;
use App\Http\Controllers\Api\V1\AiTokenController;
use App\Http\Controllers\Api\V1\AiTopUpController;
use App\Http\Controllers\Api\V1\AnnotationController;
use App\Http\Controllers\Api\V1\AssistantController;
use App\Http\Controllers\Api\V1\AssistantRoomController;
use App\Http\Controllers\Api\V1\AudioController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookController;
use App\Http\Controllers\Api\V1\BookLikeController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\CommentController;
use App\Http\Controllers\Api\V1\ContentPageController;
use App\Http\Controllers\Api\V1\CouponController;
use App\Http\Controllers\Api\V1\DeepDiveController;
use App\Http\Controllers\Api\V1\EngagementController;
use App\Http\Controllers\Api\V1\ExploreController;
use App\Http\Controllers\Api\V1\HomeController;
use App\Http\Controllers\Api\V1\InterestController;
use App\Http\Controllers\Api\V1\LearningController;
use App\Http\Controllers\Api\V1\LocationController;
use App\Http\Controllers\Api\V1\MarketingController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PaymentWebhookController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\ProfileOverviewController;
use App\Http\Controllers\Api\V1\ReadingController;
use App\Http\Controllers\Api\V1\SeatController;
use App\Http\Controllers\Api\V1\SummaryController;
use App\Http\Controllers\Api\V1\SummaryReportController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('webhooks/singapay', PaymentWebhookController::class)->middleware('throttle:300,1')->name('webhooks.singapay');
    Route::get('audio/{audio}', [AudioController::class, 'show'])->middleware(['signed', 'throttle:600,1'])->name('audio.show');
    Route::get('auth/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])->middleware(['signed', 'throttle:6,1'])->name('auth.email.verify');

    Route::middleware('throttle:api-auth')->prefix('auth')->name('auth.')->group(function () {
        Route::post('register', [AuthController::class, 'register'])->name('register');
        Route::post('login', [AuthController::class, 'login'])->name('login');
        Route::post('google', [AuthController::class, 'google'])->name('google');
        Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->name('forgot-password');
        Route::post('reset-password', [AuthController::class, 'resetPassword'])->name('reset-password');
    });

    Route::middleware('throttle:api')->group(function () {
        Route::get('settings', [CatalogController::class, 'settings'])->name('settings');
        Route::get('categories', [CatalogController::class, 'categories'])->name('categories.index');
        Route::get('plans', [CatalogController::class, 'plans'])->name('plans.index');
        Route::get('ai/top-ups', AiTopUpController::class)->name('ai.top-ups');
        Route::get('explore', ExploreController::class)->name('explore');
        Route::get('authors', [CatalogController::class, 'authors'])->name('authors.index');
        Route::get('authors/{author:slug}', [CatalogController::class, 'author'])->name('authors.show');
        Route::get('pages/{slug}', [ContentPageController::class, 'page'])->name('pages.show');
        Route::get('blog', [ContentPageController::class, 'blog'])->name('blog.index');
        Route::get('blog/{slug}', [ContentPageController::class, 'blogPost'])->name('blog.show');
        Route::get('banners', [EngagementController::class, 'banners'])->name('banners.index');
        Route::get('testimonials', [MarketingController::class, 'testimonials'])->name('testimonials.index');
        Route::get('faqs', [MarketingController::class, 'faqs'])->name('faqs.index');
        Route::get('books/{book:slug}/comments', [CommentController::class, 'index'])->name('books.comments.index');
        Route::get('books', [BookController::class, 'index'])->name('books.index');
        Route::get('books/{book:slug}', [BookController::class, 'show'])->name('books.show');
        Route::get('books/{book:slug}/summaries/{summary}', [SummaryController::class, 'show'])->scopeBindings()->name('books.summaries.show');

        Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function () {
            Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
            Route::post('auth/email/verification-notification', [AuthController::class, 'resendVerification'])->middleware('throttle:6,1')->name('auth.email.resend');

            Route::get('home', HomeController::class)->name('home');
            Route::get('me/interests', [InterestController::class, 'index'])->name('me.interests.index');
            Route::put('me/interests', [InterestController::class, 'update'])->middleware('throttle:30,1')->name('me.interests.update');
            Route::get('me/interests/preview', [InterestController::class, 'preview'])->middleware('throttle:60,1')->name('me.interests.preview');
            Route::get('me/recommendations', [BookController::class, 'recommendations'])->name('me.recommendations');
            Route::get('me/overview', ProfileOverviewController::class)->name('me.overview');
            Route::get('me', [ProfileController::class, 'show'])->name('me.show');
            Route::patch('me', [ProfileController::class, 'update'])->name('me.update');
            Route::post('me/avatar', [ProfileController::class, 'updateAvatar'])->middleware('throttle:10,1')->name('me.avatar.update');
            Route::delete('me/avatar', [ProfileController::class, 'destroyAvatar'])->middleware('throttle:10,1')->name('me.avatar.destroy');
            Route::put('me/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('me.password');
            Route::delete('me', [ProfileController::class, 'destroy'])->middleware('throttle:6,1')->name('me.destroy');
            Route::put('me/location', [LocationController::class, 'update'])->middleware('throttle:10,1')->name('me.location.update');
            Route::delete('me/location', [LocationController::class, 'destroy'])->middleware('throttle:10,1')->name('me.location.destroy');

            Route::post('coupons/check', [CouponController::class, 'check'])->middleware('throttle:10,1')->name('coupons.check');
            Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
            Route::post('orders', [OrderController::class, 'store'])->middleware('throttle:api-checkout')->name('orders.store');
            Route::post('ai/top-ups/orders', [OrderController::class, 'storeTopUp'])->middleware('throttle:api-checkout')->name('ai.top-ups.orders.store');
            Route::get('me/ai-tokens', AiTokenController::class)->name('me.ai-tokens');
            Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::post('orders/{order}/refund', [OrderController::class, 'requestRefund'])->middleware('throttle:6,1')->name('orders.refund');

            Route::put('books/{book:slug}/summaries/{summary}/progress', [ReadingController::class, 'updateProgress'])->scopeBindings()->name('books.summaries.progress');
            Route::post('books/{book:slug}/summaries/{summary}/reports', [SummaryReportController::class, 'store'])->scopeBindings()->middleware('throttle:10,1')->name('books.summaries.reports.store');
            Route::get('library/continue', [ReadingController::class, 'continueReading'])->name('library.continue');
            Route::get('library/completed', [ReadingController::class, 'completed'])->name('library.completed');
            Route::get('library/saved', [ReadingController::class, 'savedBooks'])->name('library.saved');
            Route::put('library/saved/{book:slug}', [ReadingController::class, 'saveBook'])->name('library.saved.store');
            Route::delete('library/saved/{book:slug}', [ReadingController::class, 'unsaveBook'])->name('library.saved.destroy');
            Route::get('library/liked', [BookLikeController::class, 'index'])->name('library.liked');
            Route::put('books/{book:slug}/like', [BookLikeController::class, 'store'])->name('books.like');
            Route::delete('books/{book:slug}/like', [BookLikeController::class, 'destroy'])->name('books.unlike');
            Route::get('streak', [ReadingController::class, 'streak'])->name('streak');

            Route::post('books/{book:slug}/summaries/{summary}/activity', [ActivityController::class, 'store'])->scopeBindings()->middleware('throttle:30,1')->name('books.summaries.activity');
            Route::get('activity', [ActivityController::class, 'index'])->name('activity.index');
            Route::get('activity/day', [ActivityController::class, 'day'])->name('activity.day');
            Route::get('activity/week', [ActivityController::class, 'week'])->name('activity.week');
            Route::get('activity/month', [ActivityController::class, 'month'])->name('activity.month');
            Route::get('activity/habits', [ActivityController::class, 'habits'])->name('activity.habits');
            Route::delete('activity', [ActivityController::class, 'destroy'])->name('activity.destroy');

            Route::get('books/{book:slug}/highlights', [AnnotationController::class, 'bookHighlights'])->name('books.highlights');
            Route::get('highlights', [AnnotationController::class, 'highlights'])->name('highlights.index');
            Route::post('highlights', [AnnotationController::class, 'storeHighlight'])->name('highlights.store');
            Route::patch('highlights/{highlight}', [AnnotationController::class, 'updateHighlight'])->name('highlights.update');
            Route::delete('highlights/{highlight}', [AnnotationController::class, 'destroyHighlight'])->name('highlights.destroy');

            Route::get('notifications', [EngagementController::class, 'notifications'])->name('notifications.index');
            Route::post('notifications/read-all', [EngagementController::class, 'markAllNotificationsRead'])->middleware('throttle:30,1')->name('notifications.read-all');
            Route::post('notifications/{announcement}/read', [EngagementController::class, 'markNotificationRead'])->name('notifications.read');
            Route::put('devices', [EngagementController::class, 'registerDevice'])->name('devices.store');
            Route::delete('devices', [EngagementController::class, 'removeDevice'])->name('devices.destroy');

            Route::post('books/{book:slug}/comments', [CommentController::class, 'store'])->middleware('throttle:10,1')->name('books.comments.store');
            Route::delete('comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
            Route::put('comments/{comment}/reactions', [CommentController::class, 'react'])->middleware('throttle:60,1')->name('comments.react');
            Route::post('comments/{comment}/report', [CommentController::class, 'report'])->middleware('throttle:10,1')->name('comments.report');
            Route::get('blocks', [CommentController::class, 'blocks'])->name('blocks.index');
            Route::put('blocks/{user}', [CommentController::class, 'block'])->name('blocks.store');
            Route::delete('blocks/{user}', [CommentController::class, 'unblock'])->name('blocks.destroy');

            Route::get('me/seats', [SeatController::class, 'index'])->name('seats.index');
            Route::post('me/seats/invites', [SeatController::class, 'invite'])->middleware('throttle:10,1')->name('seats.invite');
            Route::delete('me/seats/invites/{invite}', [SeatController::class, 'cancelInvite'])->name('seats.invite.cancel');
            Route::post('me/seats/redeem', [SeatController::class, 'redeem'])->middleware('throttle:10,1')->name('seats.redeem');
            Route::delete('me/seats/{seat}', [SeatController::class, 'remove'])->name('seats.remove');

            Route::get('affiliate', [AffiliateController::class, 'show'])->name('affiliate.show');
            Route::post('affiliate', [AffiliateController::class, 'apply'])->middleware('throttle:6,1')->name('affiliate.apply');
            Route::post('affiliate/withdrawals', [AffiliateController::class, 'withdraw'])->middleware('throttle:6,1')->name('affiliate.withdraw');

            Route::get('assistant', [AssistantController::class, 'status'])->name('assistant.status');
            Route::get('assistant/rooms/{book:slug}', AssistantRoomController::class)->name('assistant.rooms.show');
            Route::post('assistant/messages/{message}/report', [AssistantController::class, 'report'])->middleware('throttle:10,1')->name('assistant.messages.report');
            Route::get('assistant/conversations', [AssistantController::class, 'conversations'])->name('assistant.conversations.index');
            Route::get('assistant/conversations/{conversation}', [AssistantController::class, 'show'])->name('assistant.conversations.show');
            Route::delete('assistant/conversations/{conversation}', [AssistantController::class, 'destroy'])->name('assistant.conversations.destroy');
            Route::post('assistant/messages', [AssistantController::class, 'store'])->middleware('throttle:10,1')->name('assistant.messages.store');
            Route::get('books/{book:slug}/deep-dive', [DeepDiveController::class, 'show'])->name('books.deep-dive');
            Route::post('books/{book:slug}/deep-dive/unlock', [DeepDiveController::class, 'unlock'])->middleware('throttle:30,1')->name('books.deep-dive.unlock');

            Route::get('flashcards', [LearningController::class, 'flashcards'])->name('flashcards.index');
            Route::post('flashcards', [LearningController::class, 'storeFlashcard'])->name('flashcards.store');
            Route::post('flashcards/{flashcard}/review', [LearningController::class, 'reviewFlashcard'])->name('flashcards.review');
            Route::delete('flashcards/{flashcard}', [LearningController::class, 'destroyFlashcard'])->name('flashcards.destroy');

            Route::get('playlists', [LearningController::class, 'playlists'])->name('playlists.index');
            Route::post('playlists', [LearningController::class, 'storePlaylist'])->name('playlists.store');
            Route::patch('playlists/{playlist}', [LearningController::class, 'updatePlaylist'])->name('playlists.update');
            Route::delete('playlists/{playlist}', [LearningController::class, 'destroyPlaylist'])->name('playlists.destroy');
            Route::put('playlists/{playlist}/books', [LearningController::class, 'syncPlaylistBooks'])->name('playlists.books');

            Route::get('reading-plans', [LearningController::class, 'readingPlans'])->name('reading-plans.index');
            Route::post('reading-plans', [LearningController::class, 'storeReadingPlan'])->name('reading-plans.store');
            Route::patch('reading-plans/{readingPlan}', [LearningController::class, 'updateReadingPlan'])->name('reading-plans.update');
            Route::put('reading-plans/{readingPlan}/books/{book}', [LearningController::class, 'toggleReadingPlanBook'])->name('reading-plans.books');
            Route::delete('reading-plans/{readingPlan}', [LearningController::class, 'destroyReadingPlan'])->name('reading-plans.destroy');

            Route::get('leaderboard', [LearningController::class, 'leaderboard'])->name('leaderboard');
            Route::put('me/leaderboard', [LearningController::class, 'updateLeaderboardPreference'])->name('me.leaderboard');

            Route::get('annotations', [AnnotationController::class, 'index'])->name('annotations.index');
            Route::get('notes', [AnnotationController::class, 'notes'])->name('notes.index');
            Route::post('notes', [AnnotationController::class, 'storeNote'])->name('notes.store');
            Route::patch('notes/{note}', [AnnotationController::class, 'updateNote'])->name('notes.update');
            Route::delete('notes/{note}', [AnnotationController::class, 'destroyNote'])->name('notes.destroy');
        });
    });
});
