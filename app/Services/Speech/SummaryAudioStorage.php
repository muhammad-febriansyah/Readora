<?php

namespace App\Services\Speech;

use App\Models\SummaryAudio;
use App\Models\SummaryTranslation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class SummaryAudioStorage
{
    public const string DISK = 'local';

    /**
     * Audio rows are removed by database cascades, so their file paths must be read first.
     *
     * @param  Builder<SummaryTranslation>  $translations
     * @return list<string>
     */
    public function pathsFor(Builder $translations): array
    {
        return SummaryAudio::query()
            ->whereIn('summary_translation_id', $translations->select('id'))
            ->whereNotNull('file_path')
            ->pluck('file_path')
            ->values()
            ->all();
    }

    /**
     * @param  list<string>  $paths
     */
    public function delete(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk(self::DISK)->delete($paths);
        }
    }
}
