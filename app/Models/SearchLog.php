<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One catalog search from the app, kept without any user reference.
 *
 * @property int $id
 * @property string $term
 * @property string $locale
 * @property int $results_count
 * @property Carbon|null $created_at
 */
#[Fillable(['term', 'locale', 'results_count', 'created_at'])]
class SearchLog extends Model
{
    public const UPDATED_AT = null;

    public const int MIN_TERM_LENGTH = 2;

    public const int MAX_TERM_LENGTH = 100;

    /**
     * Normalize a search term so variants group together, or return null when it is too short to be useful.
     */
    public static function normalize(?string $term): ?string
    {
        $normalized = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) $term)));

        return mb_strlen($normalized) < self::MIN_TERM_LENGTH ? null : mb_substr($normalized, 0, self::MAX_TERM_LENGTH);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['results_count' => 'integer', 'created_at' => 'datetime'];
    }
}
