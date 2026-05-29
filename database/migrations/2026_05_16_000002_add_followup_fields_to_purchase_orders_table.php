<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->string('status', 45)->default('pending')->after('expected_delivery_date');
            $table->unsignedBigInteger('follow_up_user_id')->nullable()->after('status');
            $table->date('follow_up_date')->nullable()->after('follow_up_user_id');
            $table->string('follow_up_type', 45)->nullable()->after('follow_up_date');

            $table->foreign('follow_up_user_id')->references('id')->on('users')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropForeign(['follow_up_user_id']);
            $table->dropColumn([
                'status',
                'follow_up_user_id',
                'follow_up_date',
                'follow_up_type',
            ]);
        });
    }
};
