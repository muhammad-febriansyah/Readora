<?php

namespace App\Http\Middleware;

use App\Models\AdminActivity;
use BackedEnum;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records every successful change made in the admin panel. Only the route and its
 * parameters are kept, never the submitted values, so secrets and personal data stay out of the log.
 */
class LogAdminActivity
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->shouldLog($request, $response)) {
            AdminActivity::query()->create([
                'user_id' => $request->user()?->id,
                'action' => (string) ($request->route()?->getName() ?? 'unknown'),
                'method' => $request->method(),
                'path' => Str::limit('/'.ltrim($request->path(), '/'), 250, ''),
                'subject' => $this->subject($request) ?: null,
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            ]);
        }

        return $response;
    }

    private function shouldLog(Request $request, Response $response): bool
    {
        if ($request->isMethodSafe() || $response->getStatusCode() >= 400) {
            return false;
        }

        return ! ($request->hasSession() && $request->session()->has('errors'));
    }

    /**
     * Route parameters reduced to plain identifiers.
     *
     * @return array<string, int|string>
     */
    private function subject(Request $request): array
    {
        return collect($request->route()?->parameters() ?? [])
            ->map(fn (mixed $value): int|string|null => match (true) {
                $value instanceof Model => $value->getKey(),
                $value instanceof BackedEnum => $value->value,
                is_int($value), is_string($value) => $value,
                default => null,
            })
            ->filter(fn (int|string|null $value): bool => $value !== null)
            ->all();
    }
}
