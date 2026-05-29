<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE `job_cards` CHANGE `sale_order_id` `sale_order_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL");
        DB::statement("ALTER TABLE `job_cards` ADD `serial_number` VARCHAR(255) NULL DEFAULT NULL AFTER `job_no`");
        DB::statement("ALTER TABLE `job_cards` ADD `name` VARCHAR(255) NULL DEFAULT NULL AFTER `serial_number`");
        DB::statement("ALTER TABLE `job_cards` ADD `demand_qty` DOUBLE(8, 2) NULL DEFAULT NULL AFTER `bom_id`");
        DB::statement("ALTER TABLE `job_cards` ADD `piece` DOUBLE(8, 2) NULL DEFAULT NULL AFTER `planned_qty`");
        DB::statement("ALTER TABLE `job_cards` ADD `colour` VARCHAR(255) NULL DEFAULT NULL AFTER `piece`");
        DB::statement("ALTER TABLE `job_cards` ADD `estimated_piece` DOUBLE(8, 2) NULL DEFAULT NULL AFTER `colour`");
        DB::statement("ALTER TABLE `job_cards` ADD `total_piece` DOUBLE(8, 2) NULL DEFAULT NULL AFTER `estimated_piece`");
        DB::statement("ALTER TABLE `job_cards` ADD `actual_piece` DOUBLE(8, 2) NULL DEFAULT NULL AFTER `total_piece`");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE `job_cards` DROP COLUMN `actual_piece`");
        DB::statement("ALTER TABLE `job_cards` DROP COLUMN `total_piece`");
        DB::statement("ALTER TABLE `job_cards` DROP COLUMN `estimated_piece`");
        DB::statement("ALTER TABLE `job_cards` DROP COLUMN `colour`");
        DB::statement("ALTER TABLE `job_cards` DROP COLUMN `piece`");
        DB::statement("ALTER TABLE `job_cards` DROP COLUMN `demand_qty`");
        DB::statement("ALTER TABLE `job_cards` DROP COLUMN `name`");
        DB::statement("ALTER TABLE `job_cards` DROP COLUMN `serial_number`");
        DB::statement("ALTER TABLE `job_cards` CHANGE `sale_order_id` `sale_order_id` BIGINT(20) UNSIGNED NOT NULL");
    }
};
