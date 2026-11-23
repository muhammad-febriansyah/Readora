<?php

namespace App\Jobs;

use App\Actions\Books\GenerateSummaryAudioAction;
use App\Enums\AudioStatus;
use App\Models\SummaryTranslation;
use App\Services\Speech\SpeechSynthesisException;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenerateSummaryAudio implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /**
     * Every attempt costs OpenAI usage, so a failed job waits for an admin to retry it.
     */
    public int $tries = 1;

    /**
     * The number of seconds the job can run before timing out.
     */
    public int $timeout = 1800;

    /**
     * The number of seconds after which the unique lock is released.
     */
    public int $uniqueFor = 2100;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public SummaryTranslation $translation) {}

    public function uniqueId(): string
    {
        return (string) $this->translation->id;
    }

    /**
     * Execute the job.
     */
    public function handle(GenerateSummaryAudioAction $generateAudio): void
    {
        $generateAudio->handle($this->translation);
    }

    /**
     * Record why generation failed so the admin can see it in the editor.
     */
    public function failed(?Throwable $exception): void
    {
        $this->translation->audio()->update([
            'status' => AudioStatus::Failed,
            'error_message' => $exception instanceof SpeechSynthesisException
                ? $exception->getMessage()
                : 'Pembuatan voice gagal. Coba lagi.',
        ]);
    }
}
