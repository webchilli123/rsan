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
        DB::statement("ALTER TABLE `warehouse_stocks` CHANGE `opening_qty` `opening_qty` FLOAT NULL DEFAULT NULL");
        DB::statement("ALTER TABLE `warehouse_stocks` CHANGE `qty` `qty` FLOAT NULL DEFAULT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
