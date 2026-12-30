<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddCompanyDiscountAmountToTransactions extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('transactions', 'company_discount_amount')) {
                $table->decimal('company_discount_amount', 22, 4)->default(0)->after('products_damage_amount');
            }
        });

        if (Schema::hasColumn('transactions', 'company_discount_amount')) {
            DB::statement('UPDATE `transactions` SET `company_discount_amount` = COALESCE(`company_discount_amount`, 0)');
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (Schema::hasColumn('transactions', 'company_discount_amount')) {
                $table->dropColumn('company_discount_amount');
            }
        });
    }
}
