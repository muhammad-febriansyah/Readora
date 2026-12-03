<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * The color that stands out on a book cover, used by the app as the backdrop of the home carousel.
 */
class CoverColor
{
    public const string FALLBACK = '#016040';

    private const int SAMPLE_SIZE = 24;

    /**
     * Colors are grouped in steps, so slightly different shades of the same color count together.
     */
    private const int STEP = 32;

    /**
     * Uploads get a new name whenever they change, so the color of a path never does. A cover that
     * could not be read is tried again after an hour.
     */
    public function of(?string $coverPath): string
    {
        if ($coverPath === null) {
            return self::FALLBACK;
        }

        $key = "cover-color:{$coverPath}";
        $cached = Cache::get($key);

        if (is_string($cached)) {
            return $cached;
        }

        $color = $this->read($coverPath);

        if ($color === null) {
            Cache::put($key, self::FALLBACK, now()->addHour());

            return self::FALLBACK;
        }

        Cache::forever($key, $color);

        return $color;
    }

    private function read(string $coverPath): ?string
    {
        try {
            $image = imagecreatefromstring((string) Storage::disk('public')->get($coverPath));
        } catch (Throwable) {
            $image = false;
        }

        if ($image === false) {
            return null;
        }

        $sample = imagescale($image, self::SAMPLE_SIZE, self::SAMPLE_SIZE);

        if ($sample === false) {
            return null;
        }

        /** @var array<string, array{count: int, red: int, green: int, blue: int}> $groups */
        $groups = [];

        for ($y = 0; $y < self::SAMPLE_SIZE; $y++) {
            for ($x = 0; $x < self::SAMPLE_SIZE; $x++) {
                ['red' => $red, 'green' => $green, 'blue' => $blue] = imagecolorsforindex($sample, (int) imagecolorat($sample, $x, $y));
                $key = implode('-', [intdiv($red, self::STEP), intdiv($green, self::STEP), intdiv($blue, self::STEP)]);
                $group = $groups[$key] ?? ['count' => 0, 'red' => 0, 'green' => 0, 'blue' => 0];
                $groups[$key] = [
                    'count' => $group['count'] + 1,
                    'red' => $group['red'] + $red,
                    'green' => $group['green'] + $green,
                    'blue' => $group['blue'] + $blue,
                ];
            }
        }

        usort($groups, fn (array $first, array $second): int => $second['count'] <=> $first['count']);
        $main = $groups[0];

        return sprintf('#%02x%02x%02x', intdiv($main['red'], $main['count']), intdiv($main['green'], $main['count']), intdiv($main['blue'], $main['count']));
    }
}
