<?php

namespace App\Actions\Books;

use App\Enums\AudioStatus;
use App\Jobs\GenerateSummaryAudio;
use App\Models\SummaryTranslation;

class QueueSummaryAudioAction
{
    /**
     * Mark the voice as pending and queue its generation from the saved chapters.
     */
    public function handle(SummaryTranslation $translation): void
    {
        $translation->audio()->updateOrCreate([], [
            'status' => AudioStatus::Pending,
            'error_message' => null,
        ]);

        GenerateSummaryAudio::dispatch($translation);
    }
}
