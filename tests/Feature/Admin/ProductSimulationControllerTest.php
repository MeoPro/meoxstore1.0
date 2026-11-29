<?php

use App\Jobs\ProcessProductSimulationActivity;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\ProductSimulationManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

it('restricts the simulation dashboard and actions to administrators', function () {
    $this->get(route('admin.product-simulation.index'))
        ->assertRedirectToRoute('login');

    $customer = User::factory()->create(['is_admin' => false]);
    $this->actingAs($customer)
        ->get(route('admin.product-simulation.index'))
        ->assertForbidden();

    $this->post(route('admin.product-simulation.demo'))
        ->assertForbidden();
});

it('shows simulation settings, schedule, history, and the internal-only notice', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin)
        ->get(route('admin.product-simulation.index'))
        ->assertOk()
        ->assertSee('Product Simulation')
        ->assertSee('Asia/Jakarta (WIB)')
        ->assertSee('Run demo')
        ->assertSee('Production requires the Laravel scheduler')
        ->assertSee('Separate from real orders');
});

it('shows the next daily run in WIB and advances it to tomorrow after the configured time', function () {
    $this->travelTo('2026-11-30 23:00:00+07:00');
    DB::table('product_simulation_settings')->where('id', 1)->update([
        'is_enabled' => true,
        'run_at' => '08:15:00',
    ]);
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->get(route('admin.product-simulation.index'))
        ->assertOk()
        ->assertSee('01 Dec 2026, 08:15');
});

it('saves valid daily simulation settings', function () {
    config(['queue.default' => 'database']);
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->put(route('admin.product-simulation.update'), [
            'is_enabled' => '1',
            'run_at' => '23:45',
            'products_per_run' => '4',
            'activities_per_run' => '7',
        ])
        ->assertRedirectToRoute('admin.product-simulation.index')
        ->assertSessionHas('success', 'Product simulation settings updated.');

    $this->assertDatabaseHas('product_simulation_settings', [
        'id' => 1,
        'is_enabled' => 1,
        'run_at' => '23:45:00',
        'products_per_run' => 4,
        'activities_per_run' => 7,
    ]);
});

it('rejects simulation batch sizes above ten without changing settings', function () {
    config(['queue.default' => 'database']);
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->put(route('admin.product-simulation.update'), [
            'is_enabled' => '1',
            'run_at' => '00:00',
            'products_per_run' => '11',
            'activities_per_run' => '10',
        ])
        ->assertSessionHasErrors('products_per_run');

    $this->assertDatabaseHas('product_simulation_settings', [
        'id' => 1,
        'is_enabled' => 0,
        'products_per_run' => 10,
    ]);
});

it('queues isolated demo activities for active in-stock products only', function () {
    config(['queue.default' => 'database']);
    $admin = User::factory()->create(['is_admin' => true]);
    DB::table('product_simulation_settings')->where('id', 1)->update([
        'products_per_run' => 2,
        'activities_per_run' => 3,
    ]);

    $eligibleProducts = Product::factory()
        ->count(3)
        ->has(ProductVariant::factory()->state([
            'status' => 'active',
            'stock' => 5,
            'maximum_quantity' => 5,
        ]), 'variants')
        ->create();
    $inactiveProduct = Product::factory()
        ->has(ProductVariant::factory()->state(['stock' => 5, 'maximum_quantity' => 5]), 'variants')
        ->create(['status' => 'inactive']);
    $outOfStockProduct = Product::factory()
        ->has(ProductVariant::factory()->state(['stock' => 0, 'maximum_quantity' => 0]), 'variants')
        ->create(['status' => 'active']);
    Queue::fake([ProcessProductSimulationActivity::class]);

    $this->actingAs($admin)
        ->post(route('admin.product-simulation.demo'))
        ->assertRedirectToRoute('admin.product-simulation.index')
        ->assertSessionHas('success');

    $this->assertDatabaseCount('product_simulation_runs', 1);
    $this->assertDatabaseCount('product_simulation_run_products', 2);
    $this->assertDatabaseCount('product_simulation_activities', 3);
    $selectedProductIds = DB::table('product_simulation_run_products')->pluck('product_id')->all();
    expect(array_intersect($selectedProductIds, [$inactiveProduct->id, $outOfStockProduct->id]))->toBe([]);
    expect(array_diff($selectedProductIds, $eligibleProducts->modelKeys()))->toBe([]);

    Queue::assertPushedOn(ProductSimulationManager::QUEUE, ProcessProductSimulationActivity::class);
    Queue::assertPushedTimes(ProcessProductSimulationActivity::class, 3);
    $this->assertDatabaseCount('orders', 0);
});

it('requires an asynchronous queue before enabling or demoing simulations', function () {
    config(['queue.default' => 'sync']);
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->put(route('admin.product-simulation.update'), [
            'is_enabled' => '1',
            'run_at' => '00:00',
            'products_per_run' => '10',
            'activities_per_run' => '10',
        ])
        ->assertSessionHasErrors('settings');

    $this->post(route('admin.product-simulation.demo'))
        ->assertSessionHasErrors('simulation');

    $this->assertDatabaseHas('product_simulation_settings', [
        'id' => 1,
        'is_enabled' => 0,
    ]);
});
