<?php

namespace App\Console\Commands;

use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\RealisticDemoSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('readora:purge-demo-readers {--force : Delete without asking}')]
#[Description('Delete the demo readers from RealisticDemoSeeder with their orders and activity, and its testimonials')]
class PurgeDemoReadersCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $userIds = User::query()->whereIn('email', array_column(RealisticDemoSeeder::people(), 'email'))->pluck('id');
        $testimonials = Testimonial::query()->whereIn('name', RealisticDemoSeeder::testimonialNames());
        $testimonialCount = (clone $testimonials)->count();

        if ($userIds->isEmpty() && $testimonialCount === 0) {
            $this->components->info('Tidak ada data demo.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Hapus {$userIds->count()} pembaca demo beserta order dan aktivitasnya, dan {$testimonialCount} testimoni demo? Ini tidak bisa dibatalkan.")) {
            return self::FAILURE;
        }

        RealisticDemoSeeder::purge($userIds);
        $testimonials->delete();

        $this->components->info("Terhapus: {$userIds->count()} pembaca demo dan {$testimonialCount} testimoni demo.");

        return self::SUCCESS;
    }
}
