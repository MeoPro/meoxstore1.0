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
        Schema::table('products', function (Blueprint $table) {
            $table->string('meta_title', 255)->nullable();
        });

        Schema::table('game_categories', function (Blueprint $table) {
            $table->string('seo_title_template', 255)->nullable();
            $table->string('seo_description_template', 320)->nullable();
        });

        Schema::table('item_categories', function (Blueprint $table) {
            $table->string('seo_title_template', 255)->nullable();
            $table->string('seo_description_template', 320)->nullable();
        });

        Schema::table('store_settings', function (Blueprint $table) {
            $table->json('seo_templates')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $table->dropColumn('seo_templates');
        });

        Schema::table('item_categories', function (Blueprint $table) {
            $table->dropColumn(['seo_title_template', 'seo_description_template']);
        });

        Schema::table('game_categories', function (Blueprint $table) {
            $table->dropColumn(['seo_title_template', 'seo_description_template']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('meta_title');
        });
    }
};
