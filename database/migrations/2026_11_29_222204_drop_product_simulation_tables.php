<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('jobs') && Schema::hasColumn('jobs', 'queue')) {
            DB::table('jobs')->where('queue', 'product-simulations')->delete();
        }

        if (Schema::hasTable('failed_jobs') && Schema::hasColumn('failed_jobs', 'queue')) {
            DB::table('failed_jobs')->where('queue', 'product-simulations')->delete();
        }

        Schema::dropIfExists('product_simulation_activities');
        Schema::dropIfExists('product_simulation_run_products');
        Schema::dropIfExists('product_simulation_runs');
        Schema::dropIfExists('product_simulation_settings');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('product_simulation_settings', function (Blueprint $table): void {
            $table->id();
            $table->boolean('is_enabled')->default(false);
            $table->time('run_at')->default('00:00:00');
            $table->unsignedTinyInteger('products_per_run')->default(10);
            $table->unsignedTinyInteger('activities_per_run')->default(10);
            $table->timestamps();
        });

        DB::table('product_simulation_settings')->insert([
            'id' => 1,
            'is_enabled' => false,
            'run_at' => '00:00:00',
            'products_per_run' => 10,
            'activities_per_run' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::create('product_simulation_runs', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('mode', 16);
            $table->date('scheduled_date')->nullable()->unique();
            $table->string('status', 24)->default('queued');
            $table->unsignedTinyInteger('product_count')->default(0);
            $table->unsignedTinyInteger('activity_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
            $table->index(['mode', 'created_at']);
        });

        Schema::create('product_simulation_run_products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('run_id')->constrained('product_simulation_runs')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->timestamps();
            $table->unique(['run_id', 'product_id']);
        });

        Schema::create('product_simulation_activities', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('run_id')->constrained('product_simulation_runs')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->unsignedTinyInteger('sequence');
            $table->string('status', 24)->default('pending');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('log_message')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['run_id', 'sequence']);
            $table->index(['run_id', 'status']);
        });
    }
};
