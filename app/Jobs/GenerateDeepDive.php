<?php

namespace App\Jobs;

use App\Actions\Ai\GenerateDeepDiveAction;
use App\Enums\DeepDiveStatus;
use App\Models\DeepDiveReport;
use App\Services\Ai\TextGenerationException;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenerateDeepDive implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /**
     * Every attempt costs OpenAI usage, so a failed job waits for an admin to retry it.
     */
    public int $tries = 1;

    /**
     * The number of seconds the job can run before timing out.
     */
    public int $timeout = 270;

    /**
     * The number of seconds after which the unique lock is released.
     */
    public int $uniqueFor = 600;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public DeepDiveReport $report) {}

    public function uniqueId(): string
    {
        return (string) $this->report->id;
    }

    /**
     * Execute the job.
     */
    public function handle(GenerateDeepDiveAction $generateDeepDive): void
    {
        $generateDeepDive->handle($this->report);
    }

    /**
     * Record why generation failed so the admin can see it on the book page.
     */
    public function failed(?Throwable $exception): void
    {
        $this->report->update([
            'status' => DeepDiveStatus::Failed,
            'error_message' => $exception instanceof TextGenerationException
                ? $exception->getMessage()
                : 'Pembuatan Deep Dive gagal. Coba lagi.',
        ]);
    }
}
