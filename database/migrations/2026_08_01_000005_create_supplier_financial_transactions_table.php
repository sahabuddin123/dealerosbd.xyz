<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSupplierFinancialTransactionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('supplier_financial_transactions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('supplier_id');
            $table->unsignedBigInteger('related_transaction_id')->nullable();
            $table->enum('type', ['debit', 'credit']);
            $table->string('sub_type')->nullable();
            $table->decimal('amount', 22, 4)->default(0);
            $table->dateTime('operation_date')->nullable();
            $table->string('reference_no')->nullable();
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['business_id', 'supplier_id'], 'supplier_financial_transactions_business_supplier_index');
            $table->index('related_transaction_id', 'supplier_financial_transactions_related_transaction_index');
            $table->index('operation_date', 'supplier_financial_transactions_operation_date_index');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('supplier_financial_transactions');
    }
}
