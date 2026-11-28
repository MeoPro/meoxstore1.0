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
        Schema::create('payment_setting_currencies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_setting_id')->constrained()->cascadeOnDelete();
            $table->string('currency', 3);
            $table->unique(['payment_setting_id', 'currency']);
        });

        DB::table('payment_settings')
            ->select(['id', 'currency'])
            ->whereNotNull('currency')
            ->orderBy('id')
            ->chunkById(250, function ($paymentSettings): void {
                DB::table('payment_setting_currencies')->insertOrIgnore(
                    $paymentSettings
                        ->map(fn (object $paymentSetting): array => [
                            'payment_setting_id' => $paymentSetting->id,
                            'currency' => $paymentSetting->currency,
                        ])
                        ->all(),
                );
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_setting_currencies');
    }
};
