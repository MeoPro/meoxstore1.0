<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('deletes simulation history and only clears simulation queue entries', function () {
    $simulationTables = [
        'product_simulation_settings',
        'product_simulation_runs',
        'product_simulation_run_products',
        'product_simulation_activities',
    ];

    foreach ($simulationTables as $tableName) {
        Schema::create($tableName, function (Blueprint $table): void {
            $table->id();
        });
        DB::table($tableName)->insert(['id' => 1]);
    }

    $now = time();
    DB::table('jobs')->insert([
        'queue' => 'product-simulations',
        'payload' => '{}',
        'attempts' => 0,
        'reserved_at' => null,
        'available_at' => $now,
        'created_at' => $now,
    ]);
    DB::table('jobs')->insert([
        'queue' => 'default',
        'payload' => '{}',
        'attempts' => 0,
        'reserved_at' => null,
        'available_at' => $now,
        'created_at' => $now,
    ]);
    DB::table('failed_jobs')->insert([
        'uuid' => (string) Str::uuid(),
        'connection' => 'database',
        'queue' => 'product-simulations',
        'payload' => '{}',
        'exception' => 'Simulation queue failure',
    ]);
    DB::table('failed_jobs')->insert([
        'uuid' => (string) Str::uuid(),
        'connection' => 'database',
        'queue' => 'default',
        'payload' => '{}',
        'exception' => 'Unrelated queue failure',
    ]);

    $migration = require database_path('migrations/2026_11_29_222204_drop_product_simulation_tables.php');
    $migration->up();

    foreach ($simulationTables as $tableName) {
        expect(Schema::hasTable($tableName))->toBeFalse();
    }

    $this->assertDatabaseCount('jobs', 1);
    $this->assertDatabaseHas('jobs', ['queue' => 'default']);
    $this->assertDatabaseCount('failed_jobs', 1);
    $this->assertDatabaseHas('failed_jobs', ['queue' => 'default']);
});
