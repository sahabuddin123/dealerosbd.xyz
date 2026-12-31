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
        if (! Schema::hasColumn('transaction_sell_lines', 'free_quantity')) {
            Schema::table('transaction_sell_lines', function (Blueprint $table) {
                $table->decimal('free_quantity', 22, 4)->default(0)->after('sold_quantity');
                $table->index('free_quantity', 'tsl_free_quantity_idx');
            });
        }

        if (! Schema::hasTable('free_goods_settlements')) {
            Schema::create('free_goods_settlements', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('business_id')->index();
                $table->unsignedInteger('location_id')->index();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->unsignedInteger('product_id')->index();
                $table->unsignedInteger('variation_id')->index();
                $table->decimal('returned_quantity', 22, 4)->default(0);
                $table->decimal('unit_dp', 22, 4)->default(0);
                $table->decimal('total_value', 22, 4)->default(0);
                $table->date('settlement_date')->index();
                $table->string('reference_no', 100)->nullable();
                $table->unsignedInteger('stock_transaction_id')->nullable()->index();
                $table->text('notes')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();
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
        if (Schema::hasTable('free_goods_settlements')) {
            Schema::dropIfExists('free_goods_settlements');
        }

        if (Schema::hasColumn('transaction_sell_lines', 'free_quantity')) {
            Schema::table('transaction_sell_lines', function (Blueprint $table) {
                $table->dropIndex('tsl_free_quantity_idx');
                $table->dropColumn('free_quantity');
            });
        }
    }
};
