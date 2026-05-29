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
        Schema::table('quotations', function (Blueprint $table) {
            $table->decimal('amount', 10,2)->nullable()->after('status');
            $table->decimal('receivable_amount', 10,2)->nullable()->after('amount');
            $table->decimal('freight', 10,2)->nullable()->after('receivable_amount');
            $table->decimal('discount', 10,2)->nullable()->after('freight');
            $table->decimal('other_charge', 10,2)->nullable()->after('discount');
        });

        Schema::table('quotation_items', function (Blueprint $table) {
            $table->decimal('weight', 10,4)->nullable()->after('qty');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            //
        });
    }
};
