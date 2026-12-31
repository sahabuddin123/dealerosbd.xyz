<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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
        if (! Schema::hasColumn('purchase_lines', 'free_quantity')) {
            Schema::table('purchase_lines', function (Blueprint $table) {
                $table->decimal('free_quantity', 22, 4)->default(0)->after('quantity');
                $table->index('free_quantity', 'pl_free_quantity_idx');
            });
        }

        if (Schema::hasTable('free_goods_settlements')) {
            if (! Schema::hasColumn('free_goods_settlements', 'settlement_type')) {
                Schema::table('free_goods_settlements', function (Blueprint $table) {
                    $table->string('settlement_type', 20)->default('product')->after('company_id');
                    $table->index('settlement_type', 'fgs_settlement_type_idx');
                });
            }

            if (! Schema::hasColumn('free_goods_settlements', 'settlement_amount')) {
                Schema::table('free_goods_settlements', function (Blueprint $table) {
                    $table->decimal('settlement_amount', 22, 4)->default(0)->after('total_value');
                });
            }

            // Allow general/company-level amount reimbursements without requiring a single product/variation
            DB::statement('ALTER TABLE `free_goods_settlements` MODIFY `product_id` INT UNSIGNED NULL, MODIFY `variation_id` INT UNSIGNED NULL');
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('free_goods_settlements')) {
            if (Schema::hasColumn('free_goods_settlements', 'settlement_amount')) {
                Schema::table('free_goods_settlements', function (Blueprint $table) {
                    $table->dropColumn('settlement_amount');
                });
            }
            if (Schema::hasColumn('free_goods_settlements', 'settlement_type')) {
                Schema::table('free_goods_settlements', function (Blueprint $table) {
                    $table->dropIndex('fgs_settlement_type_idx');
                    $table->dropColumn('settlement_type');
                });
            }
        }

        if (Schema::hasColumn('purchase_lines', 'free_quantity')) {
            Schema::table('purchase_lines', function (Blueprint $table) {
                $table->dropIndex('pl_free_quantity_idx');
                $table->dropColumn('free_quantity');
            });
        }
    }
};
