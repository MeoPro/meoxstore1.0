<?php

namespace App\Console\Commands;

use App\Services\ProductSimulationManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class GenerateDailyProductSimulation extends Command
{
    protected $signature = 'app:generate-daily-product-simulation';

    protected $description = 'Create the daily internal product simulation run.';

    public function handle(ProductSimulationManager $manager): int
    {
        $date = now(ProductSimulationManager::TIMEZONE)->toDateString();
        $lock = Cache::lock("product-simulation:daily:{$date}", 300);

        if (! $lock->get()) {
            $this->info("A product simulation run for {$date} is already in progress.");

            return self::SUCCESS;
        }

        try {
            $run = $manager->createScheduledRun();
        } finally {
            $lock->release();
        }

        if ($run === null) {
            $this->info("No new product simulation run was created for {$date}.");

            return self::SUCCESS;
        }

        $this->info("Queued simulation run {$run['run_id']} with {$run['product_count']} product(s) and {$run['activity_count']} activity record(s).");

        return self::SUCCESS;
    }
}
