<?php

namespace App\Jobs;

use App\Actions\Books\SyncRingkasPahamBooksAction;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SyncRingkasPahamBooks implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 1;

    /**
     * The number of seconds the job can run before timing out.
     */
    public int $timeout = 300;

    /**
     * Execute the job.
     */
    public function handle(SyncRingkasPahamBooksAction $syncBooks): void
    {
        $summary = $syncBooks->handle();

        Log::info('RingkasPaham books sync finished.', $summary);
    }
}
