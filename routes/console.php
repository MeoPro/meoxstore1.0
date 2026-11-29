<?php

use App\Console\Commands\GenerateDailyProductSimulation;
use App\Console\Commands\ProcessProductSimulationQueue;
use App\Console\Commands\ProcessQueueWorker;
use App\Console\Commands\SyncStoreAvailability;
use App\Services\ProductSimulationManager;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:prune-unpaid-orders')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('app:auto-complete-order-reviews')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::call(static function (): void {
    Cache::put('admin.system-status.scheduler-last-seen', now()->timestamp, now()->addMinutes(3));
})->everyMinute();

Schedule::command(SyncStoreAvailability::class)
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command(ProcessQueueWorker::class)
    ->everyMinute()
    ->withoutOverlapping(15);

if (Schema::hasTable('product_simulation_settings')) {
    $productSimulationSettings = DB::table('product_simulation_settings')->where('id', 1)->first();

    if ($productSimulationSettings !== null && (bool) $productSimulationSettings->is_enabled) {
        Schedule::command(GenerateDailyProductSimulation::class)
            ->dailyAt(substr((string) $productSimulationSettings->run_at, 0, 5))
            ->timezone(ProductSimulationManager::TIMEZONE)
            ->name('daily-product-simulation')
            ->onOneServer()
            ->withoutOverlapping(30);
    }
}

Schedule::command(ProcessProductSimulationQueue::class)
    ->everyMinute()
    ->name('product-simulation-queue')
    ->onOneServer()
    ->withoutOverlapping(2);
