@extends('admin.layout')

@section('title', 'Product Simulation')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Product Simulation</h1>
            <p>Private background test data, isolated from orders, public sales, and customer rankings.</p>
        </div>
        <form method="POST" action="{{ route('admin.product-simulation.demo') }}">
            @csrf
            <button class="btn btn-primary" type="submit" @disabled(! $backgroundQueueReady)>
                Run demo
            </button>
        </form>
    </div>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    @foreach (['settings', 'simulation'] as $errorKey)
        @if ($errors->has($errorKey))
            <div class="alert alert-danger" role="alert">{{ $errors->first($errorKey) }}</div>
        @endif
    @endforeach

    @if (! $backgroundQueueReady)
        <div class="alert alert-warning" role="alert">
            Queue connection <strong>{{ $queueConnection }}</strong> cannot run background simulations. Configure an asynchronous queue connection before enabling this feature.
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <section class="panel p-3 h-100">
                <div class="text-muted small">System status</div>
                <strong class="d-block mt-1">{{ $settings->is_enabled ? 'ON' : 'OFF' }}</strong>
                <span class="small text-muted">Admin-only simulation</span>
            </section>
        </div>
        <div class="col-6 col-xl-3">
            <section class="panel p-3 h-100">
                <div class="text-muted small">Next daily run</div>
                <strong class="d-block mt-1">
                    {{ $nextRunAt?->format('d M Y, H:i') ?? 'Disabled' }}
                </strong>
                <span class="small text-muted">Asia/Jakarta (WIB)</span>
            </section>
        </div>
        <div class="col-6 col-xl-3">
            <section class="panel p-3 h-100">
                <div class="text-muted small">Products selected</div>
                <strong class="d-block mt-1">{{ number_format($selectedProductCount) }}</strong>
                <span class="small text-muted">{{ number_format($availableProductCount) }} active and in stock</span>
            </section>
        </div>
        <div class="col-6 col-xl-3">
            <section class="panel p-3 h-100">
                <div class="text-muted small">Activity records</div>
                <strong class="d-block mt-1">{{ number_format($activityCount) }}</strong>
                <span class="small text-muted">Separate from real orders</span>
            </section>
        </div>
    </div>

    <section class="panel p-4 mb-4">
        <div class="mb-3">
            <h2 class="h5 mb-1">Daily schedule and limits</h2>
            <p class="text-muted mb-0">Each run selects up to 10 active, in-stock catalog products and queues up to 10 internal activity records.</p>
        </div>

        <form method="POST" action="{{ route('admin.product-simulation.update') }}">
            @csrf
            @method('PUT')

            <div class="row g-3 align-items-end">
                <div class="col-12">
                    <input type="hidden" name="is_enabled" value="0">
                    <div class="form-check">
                        <input
                            class="form-check-input"
                            id="product-simulation-enabled"
                            type="checkbox"
                            name="is_enabled"
                            value="1"
                            @checked(old('is_enabled', $settings->is_enabled))
                        >
                        <label class="form-check-label fw-semibold" for="product-simulation-enabled">
                            Enable automatic daily simulation
                        </label>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="product-simulation-run-at">Execution time (WIB)</label>
                    <input
                        class="form-control"
                        id="product-simulation-run-at"
                        type="time"
                        name="run_at"
                        value="{{ old('run_at', substr((string) $settings->run_at, 0, 5)) }}"
                        required
                    >
                    @error('run_at')
                        <div class="form-text text-danger">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-6 col-md-4">
                    <label class="form-label" for="product-simulation-product-count">Products per run</label>
                    <input
                        class="form-control"
                        id="product-simulation-product-count"
                        type="number"
                        name="products_per_run"
                        min="1"
                        max="10"
                        value="{{ old('products_per_run', $settings->products_per_run) }}"
                        required
                    >
                    @error('products_per_run')
                        <div class="form-text text-danger">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-6 col-md-4">
                    <label class="form-label" for="product-simulation-activity-count">Activities per run</label>
                    <input
                        class="form-control"
                        id="product-simulation-activity-count"
                        type="number"
                        name="activities_per_run"
                        min="1"
                        max="10"
                        value="{{ old('activities_per_run', $settings->activities_per_run) }}"
                        required
                    >
                    @error('activities_per_run')
                        <div class="form-text text-danger">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-12 d-flex flex-wrap align-items-center gap-3">
                    <button class="btn btn-primary" type="submit">Save settings</button>
                    <span class="small text-muted">Activity records are test data only; they never create orders, reviews, public counters, or leaderboard entries.</span>
                </div>
                <div class="col-12 small text-muted">
                    Production requires the Laravel scheduler to run every minute (see Admin System Status for the cPanel Cron command). Parallel queue processing also requires PHP CLI process support.
                </div>
            </div>
        </form>
    </section>

    <section class="panel p-4 mb-4">
        <div class="mb-3">
            <h2 class="h5 mb-1">Daily execution history</h2>
            <p class="text-muted mb-0">Scheduled and demo runs, including their final status and selected counts.</p>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Run</th>
                        <th>Type</th>
                        <th>Scheduled date</th>
                        <th>Status</th>
                        <th>Products</th>
                        <th>Activities</th>
                        <th>Started (WIB)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentRuns as $run)
                        <tr>
                            <td><code>{{ $run->uuid }}</code></td>
                            <td>{{ ucfirst($run->mode) }}</td>
                            <td>{{ $run->scheduled_date ?? '-' }}</td>
                            <td>{{ ucwords(str_replace('_', ' ', $run->status)) }}</td>
                            <td>{{ $run->product_count }}</td>
                            <td>{{ $run->activity_count }}</td>
                            <td>
                                {{ $run->created_at ? \Illuminate\Support\Carbon::parse($run->created_at)->timezone(\App\Services\ProductSimulationManager::TIMEZONE)->format('d M Y, H:i') : '-' }}
                            </td>
                        </tr>
                        @if ($run->error_message)
                            <tr>
                                <td class="text-danger small" colspan="7">{{ $run->error_message }}</td>
                            </tr>
                        @endif
                    @empty
                        <tr><td class="text-muted text-center py-4" colspan="7">No simulation runs have been recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $recentRuns->links() }}</div>
    </section>

    <section class="panel p-4">
        <div class="mb-3">
            <h2 class="h5 mb-1">Activity log</h2>
            <p class="text-muted mb-0">Each entry is an isolated background simulation event; no customer purchase is represented.</p>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Activity ID</th>
                        <th>Product snapshot</th>
                        <th>Run type</th>
                        <th>Status</th>
                        <th>Attempts</th>
                        <th>Log</th>
                        <th>Created (WIB)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentActivities as $activity)
                        <tr>
                            <td><code>{{ $activity->uuid }}</code></td>
                            <td>{{ $activity->product_name }}</td>
                            <td>{{ ucfirst($activity->mode) }}</td>
                            <td>{{ ucfirst($activity->status) }}</td>
                            <td>{{ $activity->attempts }}</td>
                            <td class="small">
                                {{ $activity->error_message ?: ($activity->log_message ?: 'Waiting for a queue worker.') }}
                            </td>
                            <td>
                                {{ $activity->created_at ? \Illuminate\Support\Carbon::parse($activity->created_at)->timezone(\App\Services\ProductSimulationManager::TIMEZONE)->format('d M Y, H:i') : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr><td class="text-muted text-center py-4" colspan="7">No simulation activity has been recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $recentActivities->links() }}</div>
    </section>
@endsection
