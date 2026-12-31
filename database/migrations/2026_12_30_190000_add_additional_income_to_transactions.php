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
        if (! Schema::hasColumn('transactions', 'additional_income_amount')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->decimal('additional_income_amount', 22, 4)->default(0)->after('products_damage_amount');
                $table->string('additional_income_note', 255)->nullable()->after('additional_income_amount');
                $table->index('additional_income_amount', 'tx_additional_income_idx');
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
        if (Schema::hasColumn('transactions', 'additional_income_amount')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropIndex('tx_additional_income_idx');
                $table->dropColumn(['additional_income_amount', 'additional_income_note']);
            });
        }
    }
};
