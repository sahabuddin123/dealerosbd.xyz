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
        Schema::table('transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('transactions', 'company_discount_type')) {
                $table->string('company_discount_type', 20)->default('fixed')->after('company_discount_amount');
            }
            if (! Schema::hasColumn('transactions', 'company_discount_value')) {
                $table->decimal('company_discount_value', 22, 4)->default(0)->after('company_discount_type');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (Schema::hasColumn('transactions', 'company_discount_value')) {
                $table->dropColumn('company_discount_value');
            }
            if (Schema::hasColumn('transactions', 'company_discount_type')) {
                $table->dropColumn('company_discount_type');
            }
        });
    }
};
