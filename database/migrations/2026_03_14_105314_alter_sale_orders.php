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
        Schema::table('sale_orders', function (Blueprint $table) {
            $table->boolean('is_editable')->default(true)->after('updated_at');
            $table->boolean('is_deletable')->default(true)->after('is_editable');
        });

        Schema::table('job_cards', function (Blueprint $table) {
            $table->boolean('is_editable')->default(true)->after('updated_at');
            $table->boolean('is_deletable')->default(true)->after('is_editable');
        });

        Schema::table('job_card_processes', function (Blueprint $table) {
            $table->foreign('job_card_id')->references('id')->on('job_cards')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sale_orders', function (Blueprint $table) {
            //
        });
    }
};
