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
        Schema::table('items', function (Blueprint $table) {
            $table->unsignedBigInteger('unit_id')->nullable()->after('brand_id');
            $table->unsignedBigInteger('item_group_id')->nullable()->after('unit_id');
            $table->unsignedBigInteger('item_category_id')->nullable()->after('item_group_id');

            $table->foreign('unit_id')->references('id')->on('units')->onDelete('restrict');
            $table->foreign('item_group_id')->references('id')->on('item_groups')->onDelete('restrict');
            $table->foreign('item_category_id')->references('id')->on('item_categories')->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            //
        });
    }
};
