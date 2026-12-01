<?php

namespace App\Http\Middleware;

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
        app()->setLocale($this->locales->resolve($request)->value);

        return $next($request);
    }
}
