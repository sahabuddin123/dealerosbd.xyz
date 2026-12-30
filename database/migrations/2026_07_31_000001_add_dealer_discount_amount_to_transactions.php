<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddDealerDiscountAmountToTransactions extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('transactions', 'dealer_discount_amount')) {
                $table->decimal('dealer_discount_amount', 22, 4)->default(0)->after('company_discount_amount');
            }
        });

        DB::statement('UPDATE `transactions` SET `dealer_discount_amount` = COALESCE(`dealer_discount_amount`, 0)');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (Schema::hasColumn('transactions', 'dealer_discount_amount')) {
                $table->dropColumn('dealer_discount_amount');
            }
        });
    }
}
