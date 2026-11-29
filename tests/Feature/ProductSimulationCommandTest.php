<?php

use App\Jobs\ProcessProductSimulationActivity;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\ProductSimulationManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

it('creates at most one scheduled run per WIB date', function () {
    config(['queue.default' => 'database']);
    $this->travelTo('2026-11-30 00:01:00+07:00');
    DB::table('product_simulation_settings')->where('id', 1)->update(['is_enabled' => true]);
    Product::factory()
        ->has(ProductVariant::factory()->state([
            'status' => 'active',
            'stock' => 5,
            'maximum_quantity' => 5,
        ]), 'variants')
        ->create(['name' => 'Daily simulation eligible product']);
    Queue::fake([ProcessProductSimulationActivity::class]);

    $this->artisan('app:generate-daily-product-simulation')->assertSuccessful();
    $this->artisan('app:generate-daily-product-simulation')->assertSuccessful();

    $this->assertDatabaseCount('product_simulation_runs', 1);
    $this->assertDatabaseHas('product_simulation_runs', [
        'mode' => 'scheduled',
        'scheduled_date' => '2026-11-30',
        'status' => 'queued',
    ]);
    Queue::assertPushed(ProcessProductSimulationActivity::class, 10);
    $this->assertDatabaseCount('orders', 0);
});

it('records a failed run when no active in-stock catalog product exists', function () {
    config(['queue.default' => 'database']);
    DB::table('product_simulation_settings')->where('id', 1)->update(['is_enabled' => true]);
    Product::factory()
        ->has(ProductVariant::factory()->state(['stock' => 0, 'maximum_quantity' => 0]), 'variants')
        ->create(['status' => 'active']);
    Queue::fake([ProcessProductSimulationActivity::class]);

    $this->artisan('app:generate-daily-product-simulation')->assertSuccessful();

    $this->assertDatabaseHas('product_simulation_runs', [
        'mode' => 'scheduled',
        'status' => 'failed',
        'product_count' => 0,
        'activity_count' => 0,
    ]);
    Queue::assertNothingPushed();
});

it('completes activities without creating real orders and updates their run', function () {
    config(['queue.default' => 'database']);
    $product = Product::factory()
        ->has(ProductVariant::factory()->state([
            'status' => 'active',
            'stock' => 5,
            'maximum_quantity' => 5,
        ]), 'variants')
        ->create(['name' => 'Internal-only test product']);
    Queue::fake([ProcessProductSimulationActivity::class]);
    $run = app(ProductSimulationManager::class)->createDemoRun();
    $activityId = (int) DB::table('product_simulation_activities')
        ->where('run_id', $run['run_id'])
        ->value('id');

    (new ProcessProductSimulationActivity($activityId))->handle(app(ProductSimulationManager::class));

    $this->assertDatabaseHas('product_simulation_activities', [
        'id' => $activityId,
        'product_id' => $product->id,
        'status' => 'completed',
        'attempts' => 1,
        'log_message' => 'Internal simulation recorded. No order or sale was created.',
    ]);
    $this->assertDatabaseHas('product_simulation_runs', [
        'id' => $run['run_id'],
        'status' => 'running',
    ]);
    $this->assertDatabaseCount('orders', 0);
});

it('marks exhausted activity retries failed without stopping successful sibling activities', function () {
    config(['queue.default' => 'database']);
    $products = Product::factory()
        ->count(2)
        ->has(ProductVariant::factory()->state([
            'status' => 'active',
            'stock' => 5,
            'maximum_quantity' => 5,
        ]), 'variants')
        ->create();
    DB::table('product_simulation_settings')->where('id', 1)->update([
        'products_per_run' => 2,
        'activities_per_run' => 2,
    ]);
    Queue::fake([ProcessProductSimulationActivity::class]);
    $run = app(ProductSimulationManager::class)->createDemoRun();
    $activities = DB::table('product_simulation_activities')
        ->where('run_id', $run['run_id'])
        ->orderBy('sequence')
        ->get();
    $products->each(fn (Product $product) => $product->variants()->update(['stock' => 5]));

    (new ProcessProductSimulationActivity((int) $activities[0]->id))
        ->failed(new RuntimeException('Transient database failure'));
    (new ProcessProductSimulationActivity((int) $activities[1]->id))
        ->handle(app(ProductSimulationManager::class));

    $this->assertDatabaseHas('product_simulation_activities', [
        'id' => $activities[0]->id,
        'status' => 'failed',
        'attempts' => 3,
    ]);
    $this->assertDatabaseHas('product_simulation_activities', [
        'id' => $activities[1]->id,
        'status' => 'completed',
    ]);
    $this->assertDatabaseHas('product_simulation_runs', [
        'id' => $run['run_id'],
        'status' => 'completed_with_failures',
    ]);
});

it('does not simulate a product deactivated after selection', function () {
    config(['queue.default' => 'database']);
    $product = Product::factory()
        ->has(ProductVariant::factory()->state([
            'status' => 'active',
            'stock' => 5,
            'maximum_quantity' => 5,
        ]), 'variants')
        ->create(['status' => 'active']);
    DB::table('product_simulation_settings')->where('id', 1)->update([
        'activities_per_run' => 1,
    ]);
    Queue::fake([ProcessProductSimulationActivity::class]);
    $run = app(ProductSimulationManager::class)->createDemoRun();
    $activityId = (int) DB::table('product_simulation_activities')
        ->where('run_id', $run['run_id'])
        ->value('id');
    $product->update(['status' => 'inactive']);

    (new ProcessProductSimulationActivity($activityId))->handle(app(ProductSimulationManager::class));

    $this->assertDatabaseHas('product_simulation_activities', [
        'id' => $activityId,
        'status' => 'failed',
        'error_message' => 'The product is no longer active or in stock.',
    ]);
    $this->assertDatabaseHas('product_simulation_runs', [
        'id' => $run['run_id'],
        'status' => 'failed',
    ]);
});

it('refuses to process the simulation queue with a synchronous connection', function () {
    config(['queue.default' => 'database']);
    Product::factory()
        ->has(ProductVariant::factory()->state([
            'status' => 'active',
            'stock' => 5,
            'maximum_quantity' => 5,
        ]), 'variants')
        ->create();
    Queue::fake([ProcessProductSimulationActivity::class]);
    app(ProductSimulationManager::class)->createDemoRun();
    config(['queue.default' => 'sync']);

    $this->artisan('app:process-product-simulation-queue')
        ->assertFailed();
});

it('does not spawn queue workers when there are no pending activities', function () {
    config(['queue.default' => 'sync']);

    $this->artisan('app:process-product-simulation-queue')
        ->assertSuccessful()
        ->expectsOutput('No product simulation activities are waiting for a worker.');
});
