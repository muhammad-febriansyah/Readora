<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\ContentLocaleResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Answers the app in the reader's language: messages, validation errors, and emails sent by the request.
 */
class SetApiLocale
{
    public function __construct(private ContentLocaleResolver $locales) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->locales->resolve($request)->value;
        app()->setLocale($locale);

        $response = $next($request);

        $this->rememberLocale($request, $locale);

        return $response;
    }

    /**
     * Keep the language the reader's app asked for, so emails sent later arrive in it. Only a language
     * the app sent counts, never the site default. A query update, so an account deleted by this
     * request is not saved again.
     */
    private function rememberLocale(Request $request, string $locale): void
    {
        $user = $request->user();
        $isAsked = $request->query('locale') !== null || $request->headers->has('Accept-Language');

        if ($user instanceof User && $isAsked && $user->locale !== $locale) {
            User::query()->whereKey($user->id)->update(['locale' => $locale]);
        }
    }
}
