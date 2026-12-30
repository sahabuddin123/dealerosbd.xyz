<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

class AddSupplierFinancialPermissions extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $permissions = [
            'supplier_financial.view',
            'supplier_financial.create',
            'supplier_financial.update',
            'supplier_financial.delete',
            'supplier_financial.export',
            'supplier_financial.view_reports',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        foreach (['supplier_financial.view', 'supplier_financial.create', 'supplier_financial.update', 'supplier_financial.delete', 'supplier_financial.export', 'supplier_financial.view_reports'] as $permission) {
            Permission::where('name', $permission)->delete();
        }
    }
}
