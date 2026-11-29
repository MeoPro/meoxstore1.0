<?php

namespace App\Services;

use App\Jobs\ProcessProductSimulationActivity;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ProductSimulationManager
{
    public const TIMEZONE = 'Asia/Jakarta';

    public const QUEUE = 'product-simulations';

    public function createScheduledRun(): ?array
    {
        $settings = $this->settings();
        if (! (bool) $settings->is_enabled) {
            return null;
        }

        return $this->createRun($settings, 'scheduled', now(self::TIMEZONE)->toDateString());
    }

    /**
     * @return array{run_id: int, status: string, product_count: int, activity_count: int}
     */
    public function createDemoRun(): array
    {
        return $this->createRun($this->settings(), 'demo', null)
            ?? throw new RuntimeException('A demo simulation run could not be created.');
    }

    public function processActivity(int $activityId, int $attempts): void
    {
        DB::transaction(function () use ($activityId, $attempts): void {
            $activity = DB::table('product_simulation_activities')
                ->where('id', $activityId)
                ->lockForUpdate()
                ->first();

            if ($activity === null || in_array($activity->status, ['completed', 'failed'], true)) {
                return;
            }

            $run = DB::table('product_simulation_runs')
                ->where('id', $activity->run_id)
                ->lockForUpdate()
                ->first();

            if ($run === null) {
                return;
            }

            $now = now();
            DB::table('product_simulation_activities')
                ->where('id', $activityId)
                ->update([
                    'status' => 'processing',
                    'attempts' => max((int) $activity->attempts, $attempts),
                    'started_at' => $activity->started_at ?? $now,
                    'updated_at' => $now,
                ]);
            DB::table('product_simulation_runs')
                ->where('id', $run->id)
                ->update([
                    'status' => 'running',
                    'started_at' => $run->started_at ?? $now,
                    'updated_at' => $now,
                ]);

            $productIsAvailable = $activity->product_id !== null
                && Product::query()
                    ->whereKey($activity->product_id)
                    ->where('status', 'active')
                    ->whereHas('variants', fn ($query) => $query
                        ->where('status', 'active')
                        ->where('stock', '>', 0))
                    ->exists();

            if (! $productIsAvailable) {
                DB::table('product_simulation_activities')
                    ->where('id', $activityId)
                    ->update([
                        'status' => 'failed',
                        'error_message' => 'The product is no longer active or in stock.',
                        'completed_at' => $now,
                        'updated_at' => $now,
                    ]);
                $this->refreshRunStatus((int) $run->id);

                return;
            }

            DB::table('product_simulation_activities')
                ->where('id', $activityId)
                ->update([
                    'status' => 'completed',
                    'log_message' => 'Internal simulation recorded. No order or sale was created.',
                    'completed_at' => $now,
                    'updated_at' => $now,
                ]);

            $this->refreshRunStatus((int) $run->id);
        });
    }

    public function failActivity(int $activityId, int $attempts, Throwable $exception): void
    {
        $wasRecorded = DB::transaction(function () use ($activityId, $attempts): bool {
            $activity = DB::table('product_simulation_activities')
                ->where('id', $activityId)
                ->lockForUpdate()
                ->first();

            if ($activity === null || in_array($activity->status, ['completed', 'failed'], true)) {
                return false;
            }

            $now = now();
            DB::table('product_simulation_activities')
                ->where('id', $activityId)
                ->update([
                    'status' => 'failed',
                    'attempts' => max((int) $activity->attempts, $attempts),
                    'error_message' => 'Simulation activity failed after all retry attempts. Check the server log.',
                    'completed_at' => $now,
                    'updated_at' => $now,
                ]);

            $this->refreshRunStatus((int) $activity->run_id);

            return true;
        });

        if ($wasRecorded) {
            Log::error('A product simulation activity exhausted its retries.', [
                'activity_id' => $activityId,
                'exception' => $exception::class,
            ]);
        }
    }

    private function settings(): object
    {
        $settings = DB::table('product_simulation_settings')->where('id', 1)->first();
        if ($settings === null) {
            throw new RuntimeException('Product simulation settings are missing; run the database migrations.');
        }

        return $settings;
    }

    /**
     * @return array{run_id: int, status: string, product_count: int, activity_count: int}|null
     */
    private function createRun(object $settings, string $mode, ?string $scheduledDate): ?array
    {
        $queueConnection = config('queue.default');
        if (! is_string($queueConnection) || in_array($queueConnection, ['sync', 'null'], true)) {
            throw new RuntimeException('Product simulations require an asynchronous queue connection.');
        }

        $productsLimit = min(10, max(1, (int) $settings->products_per_run));
        $activitiesLimit = min(10, max(1, (int) $settings->activities_per_run));

        try {
            $run = DB::transaction(function () use ($mode, $productsLimit, $activitiesLimit, $scheduledDate): array {
                if ($scheduledDate !== null) {
                    $existingRun = DB::table('product_simulation_runs')
                        ->where('scheduled_date', $scheduledDate)
                        ->first();

                    if ($existingRun !== null) {
                        return [
                            'run_id' => (int) $existingRun->id,
                            'activity_ids' => [],
                            'created' => false,
                        ];
                    }
                }

                $products = Product::query()
                    ->where('status', 'active')
                    ->whereHas('variants', fn ($query) => $query
                        ->where('status', 'active')
                        ->where('stock', '>', 0))
                    ->inRandomOrder()
                    ->limit($productsLimit)
                    ->lockForUpdate()
                    ->get(['id', 'name']);
                $now = now();
                $hasProducts = $products->isNotEmpty();
                $runId = DB::table('product_simulation_runs')->insertGetId([
                    'uuid' => (string) Str::uuid(),
                    'mode' => $mode,
                    'scheduled_date' => $scheduledDate,
                    'status' => $hasProducts ? 'queued' : 'failed',
                    'product_count' => $products->count(),
                    'activity_count' => $hasProducts ? $activitiesLimit : 0,
                    'started_at' => $hasProducts ? null : $now,
                    'completed_at' => $hasProducts ? null : $now,
                    'error_message' => $hasProducts ? null : 'No active, in-stock products were available.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                if (! $hasProducts) {
                    return [
                        'run_id' => (int) $runId,
                        'activity_ids' => [],
                        'created' => true,
                    ];
                }

                $selectedProductRows = $products->map(fn (Product $product): array => [
                    'run_id' => $runId,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();
                DB::table('product_simulation_run_products')->insert($selectedProductRows);

                $activityIds = [];
                for ($sequence = 1; $sequence <= $activitiesLimit; $sequence++) {
                    $product = $products->random();
                    $activityIds[] = (int) DB::table('product_simulation_activities')->insertGetId([
                        'uuid' => (string) Str::uuid(),
                        'run_id' => $runId,
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'sequence' => $sequence,
                        'status' => 'pending',
                        'attempts' => 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                return [
                    'run_id' => (int) $runId,
                    'activity_ids' => $activityIds,
                    'created' => true,
                ];
            });
        } catch (QueryException $exception) {
            if (
                $scheduledDate !== null
                && DB::table('product_simulation_runs')->where('scheduled_date', $scheduledDate)->exists()
            ) {
                return null;
            }

            throw $exception;
        }

        if (! $run['created']) {
            return null;
        }

        foreach ($run['activity_ids'] as $activityId) {
            try {
                ProcessProductSimulationActivity::dispatch($activityId)->onQueue(self::QUEUE);
            } catch (Throwable $exception) {
                $this->recordDispatchFailure($activityId, $exception);
            }
        }

        $summary = DB::table('product_simulation_runs')->where('id', $run['run_id'])->firstOrFail();

        return [
            'run_id' => (int) $summary->id,
            'status' => (string) $summary->status,
            'product_count' => (int) $summary->product_count,
            'activity_count' => (int) $summary->activity_count,
        ];
    }

    private function recordDispatchFailure(int $activityId, Throwable $exception): void
    {
        $wasRecorded = DB::transaction(function () use ($activityId): bool {
            $activity = DB::table('product_simulation_activities')
                ->where('id', $activityId)
                ->lockForUpdate()
                ->first();

            if ($activity === null || in_array($activity->status, ['completed', 'failed'], true)) {
                return false;
            }

            $now = now();
            DB::table('product_simulation_activities')
                ->where('id', $activityId)
                ->update([
                    'status' => 'failed',
                    'error_message' => 'The activity could not be queued. Check the server log.',
                    'completed_at' => $now,
                    'updated_at' => $now,
                ]);
            $this->refreshRunStatus((int) $activity->run_id);

            return true;
        });

        if ($wasRecorded) {
            Log::error('A product simulation activity could not be queued.', [
                'activity_id' => $activityId,
                'exception' => $exception::class,
            ]);
        }
    }

    private function refreshRunStatus(int $runId): void
    {
        $summary = DB::table('product_simulation_activities')
            ->where('run_id', $runId)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count")
            ->selectRaw("SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count")
            ->selectRaw("SUM(CASE WHEN status IN ('pending', 'processing') THEN 1 ELSE 0 END) as remaining_count")
            ->first();

        $total = (int) $summary->total;
        $completed = (int) $summary->completed_count;
        $failed = (int) $summary->failed_count;
        $remaining = (int) $summary->remaining_count;
        $now = now();

        if ($remaining > 0) {
            $status = 'running';
            $completedAt = null;
        } elseif ($failed === 0 && $total > 0) {
            $status = 'completed';
            $completedAt = $now;
        } elseif ($completed > 0) {
            $status = 'completed_with_failures';
            $completedAt = $now;
        } else {
            $status = 'failed';
            $completedAt = $now;
        }

        DB::table('product_simulation_runs')
            ->where('id', $runId)
            ->update([
                'status' => $status,
                'completed_at' => $completedAt,
                'error_message' => $failed > 0 ? 'Some activities failed; inspect the activity log.' : null,
                'updated_at' => $now,
            ]);
    }
}
