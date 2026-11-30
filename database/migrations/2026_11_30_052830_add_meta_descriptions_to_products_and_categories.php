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
        Schema::table('game_categories', function (Blueprint $table) {
            $table->string('meta_description', 320)->nullable();
        });

        Schema::table('item_categories', function (Blueprint $table) {
            $table->string('meta_description', 320)->nullable();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('meta_description', 320)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('meta_description');
        });

        Schema::table('item_categories', function (Blueprint $table) {
            $table->dropColumn('meta_description');
        });

        Schema::table('game_categories', function (Blueprint $table) {
            $table->dropColumn('meta_description');
        });
    }
};
