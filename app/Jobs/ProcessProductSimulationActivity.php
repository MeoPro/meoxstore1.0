<?php

namespace App\Jobs;

use App\Services\ProductSimulationManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ProcessProductSimulationActivity implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public array $backoff = [30, 60];

    public function __construct(public readonly int $activityId) {}

    public function handle(ProductSimulationManager $manager): void
    {
        $manager->processActivity($this->activityId, max(1, $this->attempts()));
    }

    public function failed(Throwable $exception): void
    {
        app(ProductSimulationManager::class)
            ->failActivity($this->activityId, $this->tries, $exception);
    }
}
