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
        Schema::table('product_currency_rates', function (Blueprint $table): void {
            $table->decimal('idr_per_send_bobux', 14, 4)->default(170);
            $table->boolean('bobux_send_enabled')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_currency_rates', function (Blueprint $table): void {
            $table->dropColumn(['idr_per_send_bobux', 'bobux_send_enabled']);
        });
    }
};
