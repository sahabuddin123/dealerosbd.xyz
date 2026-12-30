<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddDiscountAllocationsToTransactionSellLines extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('transaction_sell_lines', function (Blueprint $table) {
            if (! Schema::hasColumn('transaction_sell_lines', 'company_discount_amount')) {
                $table->decimal('company_discount_amount', 22, 4)->default(0)->after('line_discount_amount');
            }

            if (! Schema::hasColumn('transaction_sell_lines', 'dealer_discount_amount')) {
                $table->decimal('dealer_discount_amount', 22, 4)->default(0)->after('company_discount_amount');
            }
        });

        DB::statement('UPDATE `transaction_sell_lines` SET `company_discount_amount` = COALESCE(`company_discount_amount`, 0)');
        DB::statement('UPDATE `transaction_sell_lines` SET `dealer_discount_amount` = COALESCE(`dealer_discount_amount`, 0)');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('transaction_sell_lines', function (Blueprint $table) {
            if (Schema::hasColumn('transaction_sell_lines', 'dealer_discount_amount')) {
                $table->dropColumn('dealer_discount_amount');
            }

            if (Schema::hasColumn('transaction_sell_lines', 'company_discount_amount')) {
                $table->dropColumn('company_discount_amount');
            }
        });
    }
}
