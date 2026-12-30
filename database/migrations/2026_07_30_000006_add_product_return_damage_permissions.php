<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

class AddProductReturnDamagePermissions extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        try {
            $permissions = [
                'product_return.view',
                'product_return.create',
                'product_return.edit',
                'product_return.delete',
                'product_return.report',
                'product_damage.view',
                'product_damage.create',
                'product_damage.edit',
                'product_damage.delete',
                'product_damage.approve',
                'product_damage.report',
            ];

            foreach ($permissions as $permission) {
                Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
            }
        } catch (\Exception $e) {
            // Permissions table may not exist yet, silently continue
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        try {
            $permissions = [
                'product_return.view',
                'product_return.create',
                'product_return.edit',
                'product_return.delete',
                'product_return.report',
                'product_damage.view',
                'product_damage.create',
                'product_damage.edit',
                'product_damage.delete',
                'product_damage.approve',
                'product_damage.report',
            ];

            foreach ($permissions as $permission) {
                Permission::where('name', $permission)->delete();
            }
        } catch (\Exception $e) {
            // Permissions table may not exist, silently continue
        }
    }
}
