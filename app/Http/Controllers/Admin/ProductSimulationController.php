<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ProductSimulationManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ProductSimulationController extends Controller
{
    public function index(): View
    {
        $settings = DB::table('product_simulation_settings')->where('id', 1)->first();
        if ($settings === null) {
            throw new RuntimeException('Product simulation settings are missing; run the database migrations.');
        }

        $nextRunAt = null;
        if ((bool) $settings->is_enabled) {
            $now = Carbon::now(ProductSimulationManager::TIMEZONE);
            $nextRunAt = $now->copy()->setTimeFromTimeString(substr((string) $settings->run_at, 0, 5));
            if ($nextRunAt->lessThanOrEqualTo($now)) {
                $nextRunAt->addDay();
            }
        }

        $recentRuns = DB::table('product_simulation_runs')
            ->select([
                'id',
                'uuid',
                'mode',
                'scheduled_date',
                'status',
                'product_count',
                'activity_count',
                'created_at',
                'completed_at',
                'error_message',
            ])
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'runs_page')
            ->withQueryString();

        $recentActivities = DB::table('product_simulation_activities as activities')
            ->join('product_simulation_runs as runs', 'runs.id', '=', 'activities.run_id')
            ->select([
                'activities.uuid',
                'activities.product_name',
                'activities.status',
                'activities.attempts',
                'activities.log_message',
                'activities.error_message',
                'activities.created_at',
                'activities.completed_at',
                'runs.mode',
            ])
            ->orderByDesc('activities.id')
            ->paginate(20, ['*'], 'activities_page')
            ->withQueryString();

        return view('admin.product-simulation.index', [
            'settings' => $settings,
            'nextRunAt' => $nextRunAt,
            'recentRuns' => $recentRuns,
            'recentActivities' => $recentActivities,
            'selectedProductCount' => DB::table('product_simulation_run_products')->count(),
            'activityCount' => DB::table('product_simulation_activities')->count(),
            'availableProductCount' => Product::query()
                ->where('status', 'active')
                ->whereHas('variants', fn ($query) => $query
                    ->where('status', 'active')
                    ->where('stock', '>', 0))
                ->count(),
            'queueConnection' => (string) config('queue.default', 'database'),
            'backgroundQueueReady' => $this->backgroundQueueReady(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'is_enabled' => ['required', 'boolean'],
            'run_at' => ['required', 'date_format:H:i'],
            'products_per_run' => ['required', 'integer', 'min:1', 'max:10'],
            'activities_per_run' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        if ((bool) $validated['is_enabled'] && ! $this->backgroundQueueReady()) {
            return back()->withInput()->withErrors([
                'settings' => 'Enable an asynchronous queue connection before turning on product simulations.',
            ]);
        }

        DB::table('product_simulation_settings')
            ->where('id', 1)
            ->update([
                'is_enabled' => (bool) $validated['is_enabled'],
                'run_at' => $validated['run_at'].':00',
                'products_per_run' => (int) $validated['products_per_run'],
                'activities_per_run' => (int) $validated['activities_per_run'],
                'updated_at' => now(),
            ]);

        return redirect()->route('admin.product-simulation.index')
            ->with('success', 'Product simulation settings updated.');
    }

    public function demo(ProductSimulationManager $manager): RedirectResponse
    {
        if (! $this->backgroundQueueReady()) {
            return back()->withErrors([
                'simulation' => 'Demo runs require an asynchronous queue connection.',
            ]);
        }

        try {
            $run = $manager->createDemoRun();
        } catch (RuntimeException $exception) {
            Log::error('The admin product simulation demo could not be queued.', [
                'exception' => $exception::class,
            ]);

            return back()->withErrors([
                'simulation' => 'The demo could not be queued. Check the system settings and server log.',
            ]);
        }

        if ($run['status'] === 'failed' && $run['product_count'] === 0) {
            return redirect()->route('admin.product-simulation.index')
                ->withErrors(['simulation' => 'No active, in-stock products are available for this demo.']);
        }

        return redirect()->route('admin.product-simulation.index')
            ->with('success', "Demo run {$run['run_id']} queued with {$run['product_count']} product(s) and {$run['activity_count']} internal activity record(s). No order or sale will be created.");
    }

    private function backgroundQueueReady(): bool
    {
        $connection = config('queue.default');

        return is_string($connection) && ! in_array($connection, ['sync', 'null'], true);
    }
}
