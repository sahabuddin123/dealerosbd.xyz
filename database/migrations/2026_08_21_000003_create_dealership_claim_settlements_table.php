<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (! Schema::hasTable('dealership_claim_settlements')) {
            Schema::create('dealership_claim_settlements', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('business_id')->index();
                $table->unsignedBigInteger('company_id')->index();
                $table->unsignedBigInteger('claim_id')->nullable()->index();
                $table->date('settlement_date')->index();
                $table->string('settlement_method', 50)->default('cash'); // cash, bank_transfer, mobile_banking, credit_note, purchase_adjustment, product_replacement, other
                $table->decimal('amount', 22, 4)->default(0);
                $table->string('reference_number', 100)->nullable();
                $table->unsignedInteger('payment_account_id')->nullable()->index();
                $table->string('status', 50)->default('received'); // received, applied, pending_inventory_confirmation, reversed
                $table->unsignedInteger('transaction_id')->nullable()->index();
                $table->unsignedInteger('purchase_id')->nullable()->index();
                $table->unsignedInteger('stock_transaction_id')->nullable()->index();
                $table->string('document')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedInteger('created_by')->nullable()->index();
                $table->unsignedInteger('reversed_by')->nullable()->index();
                $table->dateTime('reversed_at')->nullable();
                $table->text('reversal_reason')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('dealership_claim_settlements');
    }
};
