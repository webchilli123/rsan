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
        Schema::create('issue_challan_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('issue_challan_id')->nullable();
            $table->unsignedBigInteger('item_id')->nullable();
            $table->double('rate', 10,2)->default(0.00);
            $table->double('qty', 10,2)->default(0.00);
            $table->double('igst_per', 8, 2)->default(0.00);
            $table->double('igst', 8, 2)->default(0.00);
            $table->double('sgst_per', 8, 2)->default(0.00);
            $table->double('sgst', 8, 2)->default(0.00);
            $table->double('cgst_per', 8, 2)->default(0.00);
            $table->double('cgst', 8, 2)->default(0.00);
            $table->double('amount', 10,2)->default(0.00);
            $table->timestamps();

            $table->foreign('issue_challan_id')->references('id')->on('issue_challans')->cascadeOnDelete();
            $table->foreign('item_id')->references('id')->on('items')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('issue_challan_items');
    }
};
