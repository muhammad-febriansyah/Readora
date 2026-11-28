<?php

namespace App\Jobs;

use App\Actions\Ai\GenerateSummaryDraftAction;
use App\Enums\SummaryDraftStatus;
use App\Models\SummaryDraft;
use App\Services\Ai\TextGenerationException;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenerateSummaryDraft implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /**
     * Every attempt costs OpenAI usage, so a failed job waits for an admin to retry it.
     */
    public int $tries = 1;

    /**
     * The number of seconds the job can run before timing out.
     */
    public int $timeout = 330;

    /**
     * The number of seconds after which the unique lock is released.
     */
    public int $uniqueFor = 600;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public SummaryDraft $draft) {}

    public function uniqueId(): string
    {
        return (string) $this->draft->id;
    }

    /**
     * Execute the job.
     */
    public function handle(GenerateSummaryDraftAction $generateDraft): void
    {
        $generateDraft->handle($this->draft);
    }

    /**
     * Record why generation failed so the admin can see it in the summary editor.
     */
    public function failed(?Throwable $exception): void
    {
        $this->draft->update([
            'status' => SummaryDraftStatus::Failed,
            'error_message' => $exception instanceof TextGenerationException
                ? $exception->getMessage()
                : 'Pembuatan draf gagal. Coba lagi.',
        ]);
    }
}
