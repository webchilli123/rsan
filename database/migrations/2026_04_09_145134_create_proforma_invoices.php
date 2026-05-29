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
        Schema::create('proforma_invoices', function (Blueprint $table) {
            $table->id();
             $table->string('pi_no', 80);
            $table->unsignedBigInteger('party_id')->nullable();
            $table->date('pi_date');
            $table->string('reference_no', 80)->nullable();
            $table->double('amount', 12, 2)->default(0.00);
            $table->double('freight', 12, 2)->default(0.00);
            $table->double('discount', 8, 2)->default(0.00);
            $table->double('other_charge', 8, 2)->default(0.00);
            $table->string('other_charge_reason', 180)->nullable();
            $table->double('receivable_amount', 12, 2)->default(0.00);
            $table->string('status', 100)->nullable();
            $table->text('comments')->nullable();
            $table->longText('terms', 255)->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('party_id')->references('id')->on('parties');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('proforma_invoices');
    }
};
