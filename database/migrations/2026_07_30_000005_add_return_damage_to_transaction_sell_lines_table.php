<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddReturnDamageToTransactionSellLinesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('transaction_sell_lines') && !Schema::hasColumn('transaction_sell_lines', 'quantity_returned')) {
            Schema::table('transaction_sell_lines', function (Blueprint $table) {
                $table->decimal('quantity_returned', 12, 4)->default(0)->after('quantity_sold');
            });
        }

        if (Schema::hasTable('transaction_sell_lines') && !Schema::hasColumn('transaction_sell_lines', 'quantity_damaged')) {
            Schema::table('transaction_sell_lines', function (Blueprint $table) {
                $table->decimal('quantity_damaged', 12, 4)->default(0)->after('quantity_returned');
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
        if (Schema::hasTable('transaction_sell_lines')) {
            Schema::table('transaction_sell_lines', function (Blueprint $table) {
                if (Schema::hasColumn('transaction_sell_lines', 'quantity_returned')) {
                    $table->dropColumn('quantity_returned');
                }
                if (Schema::hasColumn('transaction_sell_lines', 'quantity_damaged')) {
                    $table->dropColumn('quantity_damaged');
                }
            });
        }
    }
}
