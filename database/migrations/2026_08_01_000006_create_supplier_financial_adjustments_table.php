<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSupplierFinancialAdjustmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('supplier_financial_adjustments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('supplier_id');
            $table->unsignedBigInteger('source_financial_transaction_id');
            $table->unsignedBigInteger('target_financial_transaction_id');
            $table->decimal('adjusted_amount', 22, 4)->default(0);
            $table->dateTime('adjustment_date')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'supplier_id'], 'supplier_financial_adjustments_business_supplier_index');
            $table->index('source_financial_transaction_id', 'supplier_financial_adjustments_source_transaction_index');
            $table->index('target_financial_transaction_id', 'supplier_financial_adjustments_target_transaction_index');
            $table->index('adjustment_date', 'supplier_financial_adjustments_adjustment_date_index');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('supplier_financial_adjustments');
    }
}
