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
        DB::statement("ALTER TABLE `employees` CHANGE `permanent_state_id` `permanent_state_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL");
        DB::statement("ALTER TABLE `employees` CHANGE `permanent_city_id` `permanent_city_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL");
        DB::statement("ALTER TABLE `employees` CHANGE `current_state_id` `current_state_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL");
        DB::statement("ALTER TABLE `employees` CHANGE `current_city_id` `current_city_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
