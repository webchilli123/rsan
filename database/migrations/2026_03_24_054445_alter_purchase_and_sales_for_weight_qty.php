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
        DB::statement("ALTER TABLE `purchase_bill_items` ADD `weight_qty` DECIMAL(10,4) NULL DEFAULT NULL AFTER `qty`");
        DB::statement("ALTER TABLE `sale_bill_items` ADD `weight_qty` DECIMAL(10,4) NULL DEFAULT NULL AFTER `qty`");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
