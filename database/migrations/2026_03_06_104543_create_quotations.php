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
        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->boolean('is_new');
            $table->tinyInteger('is_from_lead')->nullable();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->string('customer_name',45)->nullable();
            $table->string('customer_email',80)->nullable();
            $table->unsignedBigInteger('party_id')->nullable();
            $table->string('status',45);
            $table->string('pdf')->nullable();
            $table->boolean('is_email_sent')->default(0);
            $table->unsignedBigInteger('follow_up_user_id')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->string('follow_up_type',45)->nullable();
            $table->text('comments')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('lead_id')->references('id')->on('leads')->onDelete('restrict');
            $table->foreign('party_id')->references('id')->on('parties')->onDelete('restrict');
            $table->foreign('follow_up_user_id')->references('id')->on('users')->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quotations');
    }
};
