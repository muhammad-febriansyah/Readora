<?php

namespace App\Http\Middleware;

use App\Enums\ContentLocale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the language of the public website: a ?locale= link first, then the language the visitor
 * picked before, else Indonesian. The browser language is not used, so the plain address always
 * shows the Indonesian site to people and crawlers alike.
 */
class SetPublicLocale
{
    public const string COOKIE = 'readora_locale';

    private const int COOKIE_MINUTES = 60 * 24 * 365;

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $query = $request->query('locale');
        $cookie = $request->cookie(self::COOKIE);
        $requested = is_string($query) ? ContentLocale::tryFrom(strtolower($query)) : null;
        $remembered = is_string($cookie) ? ContentLocale::tryFrom($cookie) : null;
        $locale = $requested ?? $remembered ?? ContentLocale::Indonesian;

        app()->setLocale($locale->value);
        Inertia::share('locale', $locale->value);

        if ($requested !== null && $remembered !== $requested) {
            Cookie::queue(self::COOKIE, $requested->value, self::COOKIE_MINUTES);
        }

        return $next($request);
    }
}
