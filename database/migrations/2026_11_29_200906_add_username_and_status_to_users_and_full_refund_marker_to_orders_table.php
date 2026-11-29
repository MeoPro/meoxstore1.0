<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('fully_refunded_at')->nullable()->index();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 32)->nullable()->unique();
            $table->string('status', 20)->default('active')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['fully_refunded_at']);
            $table->dropColumn('fully_refunded_at');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['username']);
            $table->dropIndex(['status']);
            $table->dropColumn(['username', 'status']);
        });
    }
};
