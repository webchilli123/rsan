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
        DB::statement("ALTER TABLE `job_card_items` ADD `planned_qty` DOUBLE(10, 4) NULL DEFAULT NULL AFTER `required_qty`");
        DB::statement("ALTER TABLE `job_card_items` ADD `piece` DOUBLE(10, 4) NULL DEFAULT NULL AFTER `planned_qty`");
        DB::statement("ALTER TABLE `job_card_items` ADD `colour` VARCHAR(255) NULL DEFAULT NULL AFTER `piece`");
        DB::statement("ALTER TABLE `job_card_items` ADD `estimated_piece` DOUBLE(10, 4) NULL DEFAULT NULL AFTER `colour`");
        DB::statement("ALTER TABLE `job_card_items` ADD `total_piece` DOUBLE(10, 4) NULL DEFAULT NULL AFTER `estimated_piece`");
        DB::statement("ALTER TABLE `job_card_items` ADD `actual_piece` DOUBLE(10, 4) NULL DEFAULT NULL AFTER `total_piece`");

        DB::statement("
            UPDATE `job_card_items` jci
            INNER JOIN `job_cards` jc ON jc.`id` = jci.`job_card_id`
            SET
                jci.`planned_qty` = COALESCE(jci.`planned_qty`, jc.`planned_qty`),
                jci.`piece` = COALESCE(jci.`piece`, jc.`piece`),
                jci.`colour` = COALESCE(jci.`colour`, jc.`colour`),
                jci.`estimated_piece` = COALESCE(jci.`estimated_piece`, jc.`estimated_piece`),
                jci.`total_piece` = COALESCE(jci.`total_piece`, jc.`total_piece`),
                jci.`actual_piece` = COALESCE(jci.`actual_piece`, jc.`actual_piece`)
            WHERE jc.`item_id` = jci.`raw_item_id`
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE `job_card_items` DROP COLUMN `actual_piece`");
        DB::statement("ALTER TABLE `job_card_items` DROP COLUMN `total_piece`");
        DB::statement("ALTER TABLE `job_card_items` DROP COLUMN `estimated_piece`");
        DB::statement("ALTER TABLE `job_card_items` DROP COLUMN `colour`");
        DB::statement("ALTER TABLE `job_card_items` DROP COLUMN `piece`");
        DB::statement("ALTER TABLE `job_card_items` DROP COLUMN `planned_qty`");
    }
};
