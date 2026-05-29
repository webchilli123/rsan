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
        Schema::create('ledger_categories', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['liability', 'asset', 'contra']);
            $table->string('name', 45);
            $table->string('code', 45)->nullable();
            $table->boolean('is_pre_defined')->default(1);
            $table->bigInteger('created_by')->nullable();
            $table->bigInteger('updated_by')->nullable();
            $table->timestamps();
        });
       
        Schema::create('ledger_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 45)->nullable();
            $table->enum('type', ['simple', 'bank', 'party', 'employee'])->default('simple');
            $table->string('name', 100)->nullable();
            $table->unsignedBigInteger('ledger_category_id')->nullable();
            $table->unsignedBigInteger('party_id')->nullable();
            $table->unsignedBigInteger('employee_id')->nullable();
            $table->decimal('opening_balance', 12, 2)->default(0.00);
            $table->string('opening_balance_type', 45)->nullable();
            $table->decimal('current_balance', 12, 2)->default(0.00);
            $table->string('bank_name', 120)->nullable();
            $table->string('bank_branch_name', 120)->nullable();
            $table->string('bank_branch_address', 120)->nullable();
            $table->string('bank_branch_ifsc', 30)->nullable();
            $table->string('bank_account_no', 30)->nullable();
            $table->string('comments', 255)->nullable();
            $table->boolean('is_active')->default(1);
            $table->boolean('is_pre_defined')->default(0);
            $table->boolean('can_delete')->default(1);
            $table->boolean('allow_pay_for_end_user')->default(1);
            $table->timestamps();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            // Foreign key constraints
            $table->foreign('ledger_category_id')->references('id')->on('ledger_categories')->onDelete('restrict');
            $table->foreign('party_id')->references('id')->on('parties')->onDelete('restrict');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('restrict');
        });

        Schema::create('ledger_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('main_account_id');
            $table->unsignedBigInteger('other_account_id');
            $table->tinyInteger('is_stock_entry')->default(0);
            $table->string('voucher_type', 45);
            $table->date('voucher_date');
            $table->string('voucher_no', 80);
            $table->double('amount', 12, 3);
            $table->string('narration', 255)->nullable();

            $table->unsignedBigInteger('purchase_bill_id')->nullable();
            $table->unsignedBigInteger('purchase_return_id')->nullable();
            $table->unsignedBigInteger('sale_bill_id')->nullable();
            $table->unsignedBigInteger('sale_ship_id')->nullable();
            $table->unsignedBigInteger('sale_return_id')->nullable();
            $table->unsignedBigInteger('payment_id')->nullable();
            $table->unsignedBigInteger('manufacture_id')->nullable();

            $table->timestamps(); // created_at & updated_at
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            // Optional: foreign keys
            $table->foreign('main_account_id')->references('id')->on('ledger_accounts')->onDelete('restrict');
            $table->foreign('other_account_id')->references('id')->on('ledger_accounts')->onDelete('restrict');
        });

         Schema::create('ledger_payments', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('from_account_id');
            $table->unsignedBigInteger('to_account_id');
            $table->date('voucher_date');
            $table->string('voucher_no', 80);
            $table->double('amount', 12, 3);
            $table->string('bank_transaction_no', 80)->nullable();
            $table->string('narration', 255)->nullable();

            $table->boolean('is_advance_pay')->default(false);
            $table->boolean('can_edit')->default(true);

            $table->unsignedBigInteger('purchase_bill_id')->nullable();
            $table->unsignedBigInteger('purchase_return_id')->nullable();
            $table->unsignedBigInteger('sale_bill_id')->nullable();
            $table->unsignedBigInteger('sale_return_id')->nullable();
            $table->unsignedBigInteger('manufacture_id')->nullable();

            $table->timestamps();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            $table->foreign('from_account_id')->references('id')->on('ledger_accounts')->onDelete('restrict');
            $table->foreign('to_account_id')->references('id')->on('ledger_accounts')->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ledger_categories');
        Schema::dropIfExists('ledger_accounts');
        Schema::dropIfExists('ledger_transactions');
        Schema::dropIfExists('ledger_payments');
    }
};
