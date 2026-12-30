<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('transaction_sell_lines')) {
            return;
        }

        Schema::table('transaction_sell_lines', function (Blueprint $table) {
            if (! Schema::hasColumn('transaction_sell_lines', 'sold_quantity')) {
                $table->decimal('sold_quantity', 22, 4)->default(0)->after('quantity');
            }
        });

        // Populate sold_quantity for existing rows (quantity - quantity_returned)
        if (Schema::hasColumn('transaction_sell_lines', 'quantity')) {
            DB::statement('UPDATE `transaction_sell_lines` SET `sold_quantity` = `quantity` - COALESCE(`quantity_returned`, 0)');
        }
    }

    public function down()
    {
        if (! Schema::hasTable('transaction_sell_lines')) {
            return;
        }

        Schema::table('transaction_sell_lines', function (Blueprint $table) {
            if (Schema::hasColumn('transaction_sell_lines', 'sold_quantity')) {
                $table->dropColumn('sold_quantity');
            }
        });
    }
};
