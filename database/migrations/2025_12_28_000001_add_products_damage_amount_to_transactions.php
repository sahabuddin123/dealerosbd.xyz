<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('transactions')) {
            return;
        }

        Schema::table('transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('transactions', 'products_damage_amount')) {
                $table->decimal('products_damage_amount', 22, 4)->default(0)->after('round_off_amount');
            }
        });

        // If column exists now, populate default zeros (no-op but safe)
        if (Schema::hasColumn('transactions', 'products_damage_amount')) {
            DB::statement('UPDATE `transactions` SET `products_damage_amount` = COALESCE(`products_damage_amount`, 0)');
        }
    }

    public function down()
    {
        if (! Schema::hasTable('transactions')) {
            return;
        }

        Schema::table('transactions', function (Blueprint $table) {
            if (Schema::hasColumn('transactions', 'products_damage_amount')) {
                $table->dropColumn('products_damage_amount');
            }
        });
    }
};
