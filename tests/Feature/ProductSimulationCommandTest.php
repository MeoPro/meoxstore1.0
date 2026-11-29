<?php

use Illuminate\Console\Scheduling\Schedule as Scheduler;
use Illuminate\Support\Facades\Artisan;

it('removes product simulation commands and scheduled tasks but keeps order review automation', function () {
    $commands = Artisan::all();
    $schedule = collect(app(Scheduler::class)->events())
        ->pluck('command')
        ->filter()
        ->implode("\n");

    expect(array_key_exists('app:generate-daily-product-simulation', $commands))->toBeFalse()
        ->and(array_key_exists('app:process-product-simulation-queue', $commands))->toBeFalse()
        ->and($schedule)->not->toContain('product-simulation')
        ->and($schedule)->toContain('app:auto-complete-order-reviews');
});
