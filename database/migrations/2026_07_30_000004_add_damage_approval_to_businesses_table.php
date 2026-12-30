<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDamageApprovalToBusinessesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $businessTable = Schema::hasTable('business') ? 'business' : 'businesses';

        if (Schema::hasTable($businessTable) && !Schema::hasColumn($businessTable, 'require_damage_approval')) {
            Schema::table($businessTable, function (Blueprint $table) {
                $table->boolean('require_damage_approval')->default(false)->after('keyboard_shortcuts');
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
        $businessTable = Schema::hasTable('business') ? 'business' : 'businesses';

        if (Schema::hasTable($businessTable) && Schema::hasColumn($businessTable, 'require_damage_approval')) {
            Schema::table($businessTable, function (Blueprint $table) {
                $table->dropColumn('require_damage_approval');
            });
        }
    }
}
