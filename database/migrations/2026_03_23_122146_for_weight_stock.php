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
        DB::statement("ALTER TABLE `items` ADD `opening_stock_weight` DECIMAL(10,4) NULL DEFAULT NULL AFTER `opening_stock`");
        DB::statement("ALTER TABLE `warehouse_stocks` ADD `opening_stock_weight` DECIMAL(10,4) NULL DEFAULT NULL AFTER `opening_qty`");
        DB::statement("ALTER TABLE `warehouse_stocks` ADD `weight_qty` DECIMAL(10,4) NULL DEFAULT NULL AFTER `qty`");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
