<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The reader's own day. Phones send their offset from UTC in minutes, the web may send a timezone.
 */
class ReaderClock
{
    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'timezone' => ['nullable', 'string', Rule::in(timezone_identifiers_list())],
            'utc_offset' => ['nullable', 'integer', 'between:-720,840'],
        ];
    }

    /**
     * The timezone of a request that was validated with these rules.
     */
    public function timezone(Request $request): string
    {
        if ($request->filled('timezone')) {
            return $request->string('timezone')->toString();
        }

        if ($request->filled('utc_offset')) {
            $minutes = $request->integer('utc_offset');

            return sprintf('%s%02d:%02d', $minutes < 0 ? '-' : '+', intdiv(abs($minutes), 60), abs($minutes) % 60);
        }

        return (string) config('readora.default_timezone');
    }

    /**
     * Midnight of the reader's day, without a timezone, so it compares with stored dates.
     */
    public function today(Request $request): CarbonImmutable
    {
        return CarbonImmutable::parse(CarbonImmutable::now($this->timezone($request))->toDateString());
    }
}
