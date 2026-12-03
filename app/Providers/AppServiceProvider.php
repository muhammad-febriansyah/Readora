<?php

namespace App\Providers;

use App\Models\AiTopUpPackage;
use App\Models\Author;
use App\Models\AuthorTranslation;
use App\Models\Book;
use App\Models\BookComment;
use App\Models\BookTranslation;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Membership;
use App\Models\MembershipInvite;
use App\Models\MembershipPlan;
use App\Models\RefundRequest;
use App\Models\SubCategory;
use App\Models\SubCategoryTranslation;
use App\Models\Summary;
use App\Models\SummaryTranslation;
use App\Models\User;
use App\Models\WithdrawalRequest;
use App\Services\CatalogCache;
use App\Services\LeaderboardCache;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\SingaPayGateway;
use App\Services\Speech\PhrityRealtimeConnector;
use App\Services\Speech\RealtimeConnector;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(RealtimeConnector::class, PhrityRealtimeConnector::class);
        $this->app->bind(PaymentGateway::class, SingaPayGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        Route::model('plan', MembershipPlan::class);
        Route::model('refund', RefundRequest::class);
        Route::model('comment', BookComment::class);
        Route::model('withdrawal', WithdrawalRequest::class);
        Route::model('invite', MembershipInvite::class);
        Route::model('seat', Membership::class);
        $this->configureApiRateLimits();
        $this->configureVerificationLinks();
        $this->configureCatalogCache();
    }

    /**
     * Invalidate cached catalog reads whenever a record they are built from changes.
     */
    protected function configureCatalogCache(): void
    {
        $models = [
            Book::class, BookTranslation::class, Summary::class, SummaryTranslation::class,
            Category::class, CategoryTranslation::class, SubCategory::class, SubCategoryTranslation::class,
            Author::class, AuthorTranslation::class, MembershipPlan::class, AiTopUpPackage::class,
        ];

        // Flush after the transaction commits, so a concurrent request cannot cache the old rows under the new version.
        $flush = fn () => DB::afterCommit(fn () => app(CatalogCache::class)->flush());

        foreach ($models as $model) {
            $model::saved($flush);
            $model::deleted($flush);
        }

        // Hiding from the leaderboard, a rename, a new photo, or a deactivation must show in the rankings at once.
        User::saved(function (User $user): void {
            if ($user->wasChanged(['show_on_leaderboard', 'name', 'avatar', 'deactivated_at'])) {
                DB::afterCommit(fn () => app(LeaderboardCache::class)->flush());
            }
        });
        User::deleted(fn () => DB::afterCommit(fn () => app(LeaderboardCache::class)->flush()));
    }

    /**
     * Configure the API rate limits used by the mobile app.
     */
    protected function configureApiRateLimits(): void
    {
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('api-auth', fn (Request $request): array => [
            Limit::perMinute(10)->by('ip:'.$request->ip()),
            Limit::perMinute(5)->by('email:'.Str::lower((string) $request->input('email')).'|'.$request->ip()),
        ]);

        RateLimiter::for('api-checkout', fn (Request $request): Limit => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
    }

    /**
     * Send app members to a verification link that works without a browser session.
     */
    protected function configureVerificationLinks(): void
    {
        VerifyEmail::createUrlUsing(function (User $user): string {
            $routeName = $user->isAdmin() ? 'verification.verify' : 'api.v1.auth.email.verify';

            return URL::temporarySignedRoute($routeName, now()->addMinutes((int) config('auth.verification.expire', 60)), [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
            ]);
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        Model::preventLazyLoading(! app()->isProduction());

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
