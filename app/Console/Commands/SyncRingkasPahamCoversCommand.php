<?php

namespace App\Console\Commands;

use App\Actions\Books\DownloadBookCoversAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('ringkaspaham:sync-covers')]
#[Description('Download missing or changed RingkasPaham book covers to local storage')]
class SyncRingkasPahamCoversCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(DownloadBookCoversAction $downloadCovers): int
    {
        if (! config('services.ringkaspaham.enabled')) {
            $this->components->error('RingkasPaham sync is disabled in this environment.');

            return self::FAILURE;
        }

        $progressBar = $this->output->createProgressBar();
        $progressBar->setFormat(' %current% covers processed [%bar%] %elapsed:6s%');
        $progressBar->start();

        try {
            $summary = $downloadCovers->handle(fn (int $processed) => $progressBar->advance($processed));
        } catch (Throwable $exception) {
            $progressBar->clear();
            $this->components->error('RingkasPaham cover sync failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        $progressBar->finish();
        $this->newLine(2);

        $this->table(['Pending', 'Downloaded', 'Failed', 'Duration (s)'], [[
            $summary['pending'],
            $summary['downloaded'],
            $summary['failed'],
            $summary['duration_seconds'],
        ]]);

        if ($summary['failed'] > 0) {
            $this->components->warn(sprintf('%d covers failed and will be retried on the next run.', $summary['failed']));

            return self::FAILURE;
        }

        $this->components->info('RingkasPaham cover sync finished.');

        return self::SUCCESS;
    }
}
