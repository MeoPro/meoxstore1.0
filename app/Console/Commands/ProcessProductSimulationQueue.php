<?php

namespace App\Console\Commands;

use App\Services\ProductSimulationManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class ProcessProductSimulationQueue extends Command
{
    protected $signature = 'app:process-product-simulation-queue';

    protected $description = 'Drain product simulation jobs with a bounded parallel worker pool.';

    private const WORKER_COUNT = 3;

    public function handle(): int
    {
        $hasPendingActivities = DB::table('product_simulation_activities')
            ->whereIn('status', ['pending', 'processing'])
            ->exists();

        if (! $hasPendingActivities) {
            $this->info('No product simulation activities are waiting for a worker.');

            return self::SUCCESS;
        }

        $connection = config('queue.default');
        if (! is_string($connection) || in_array($connection, ['sync', 'null'], true)) {
            Log::error('Product simulation queue workers require an asynchronous queue connection.', [
                'connection' => $connection,
            ]);
            $this->error('Product simulation requires an asynchronous queue connection. Check the server log.');

            return self::FAILURE;
        }

        $retryAfter = (int) config("queue.connections.{$connection}.retry_after", 90);
        if ($retryAfter < 10) {
            Log::error('The product simulation queue retry_after setting must be at least 10 seconds.', [
                'connection' => $connection,
                'retry_after' => $retryAfter,
            ]);
            $this->error('The simulation queue retry_after setting is too short.');

            return self::FAILURE;
        }

        $workerTimeout = min(30, $retryAfter - 5);
        $processes = [];
        $hasFailedWorker = false;

        for ($worker = 0; $worker < self::WORKER_COUNT; $worker++) {
            $process = new Process([
                PHP_BINARY,
                base_path('artisan'),
                'queue:work',
                $connection,
                '--queue='.ProductSimulationManager::QUEUE,
                '--stop-when-empty',
                '--max-jobs=10',
                '--max-time=45',
                '--timeout='.$workerTimeout,
                '--tries=3',
            ], base_path());
            $process->setTimeout(55);

            try {
                $process->start();
                $processes[] = $process;
            } catch (RuntimeException|\LogicException $exception) {
                $hasFailedWorker = true;
                Log::error('A product simulation worker process could not be started.', [
                    'worker' => $worker + 1,
                    'exception' => $exception::class,
                ]);
            }
        }

        if ($processes === []) {
            $this->error('Unable to start simulation workers. Check PHP CLI process support and the server log.');

            return self::FAILURE;
        }

        foreach ($processes as $worker => $process) {
            try {
                $process->wait();
            } catch (ProcessTimedOutException $exception) {
                $process->stop(1);
                $hasFailedWorker = true;
                Log::error('A product simulation queue worker exceeded its time limit.', [
                    'worker' => $worker + 1,
                    'exception' => $exception::class,
                ]);
            }

            if (! $process->isSuccessful()) {
                $hasFailedWorker = true;
                Log::error('A product simulation queue worker exited unsuccessfully.', [
                    'worker' => $worker + 1,
                    'exit_code' => $process->getExitCode(),
                ]);
            }
        }

        if ($hasFailedWorker) {
            $this->error('One or more simulation workers failed. Check the server log.');

            return self::FAILURE;
        }

        $this->info('Product simulation queue processing finished.');

        return self::SUCCESS;
    }
}
