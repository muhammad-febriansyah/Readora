<?php

namespace App\Console\Commands;

use App\Actions\Books\SyncRingkasPahamBooksAction;
use App\Jobs\SyncRingkasPahamBooks;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('ringkaspaham:sync-books
    {--sync : Run the sync immediately instead of dispatching it to the queue}')]
#[Description('Sync the book catalog metadata from RingkasPaham')]
class SyncRingkasPahamBooksCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SyncRingkasPahamBooksAction $syncBooks): int
    {
        if (! config('services.ringkaspaham.enabled')) {
            $this->components->error('RingkasPaham sync is disabled in this environment.');

            return self::FAILURE;
        }

        if (! $this->option('sync')) {
            SyncRingkasPahamBooks::dispatch();

            $this->components->info('RingkasPaham book sync dispatched to the queue.');

            return self::SUCCESS;
        }

        $progressBar = $this->output->createProgressBar();
        $progressBar->setFormat(' %current% books fetched [%bar%] %elapsed:6s%');
        $progressBar->start();

        try {
            $summary = $syncBooks->handle(onPage: fn (int $rowsInPage) => $progressBar->advance($rowsInPage));
        } catch (Throwable $exception) {
            $progressBar->clear();
            $this->components->error('RingkasPaham book sync failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        $progressBar->finish();
        $this->newLine(2);

        $this->table(['Fetched', 'Upserted', 'Skipped', 'Pages', 'Duration (s)'], [[
            $summary['fetched'],
            $summary['upserted'],
            $summary['skipped'],
            $summary['pages'],
            $summary['duration_seconds'],
        ]]);

        $this->components->info('RingkasPaham book sync finished.');

        $this->call('ringkaspaham:sync-covers');

        return self::SUCCESS;
    }
}
