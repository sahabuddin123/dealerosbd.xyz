<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class OptimizeDamageRecoverablesSchema extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Remove redundant columns and add unique/indexes
        if (Schema::hasTable('damage_recoverables')) {
            Schema::table('damage_recoverables', function (Blueprint $table) {
                if (Schema::hasColumn('damage_recoverables', 'status')) {
                    $table->dropColumn('status');
                }
            });

            // Add unique constraint on (business_id, transaction_id)
            $sm = Schema::getConnection()->getDoctrineSchemaManager();
            $indexes = array_map(function($idx){return $idx->getName();}, $sm->listTableIndexes('damage_recoverables'));
            if (! in_array('damage_recoverables_business_transaction_unique', $indexes)) {
                Schema::table('damage_recoverables', function (Blueprint $table) {
                    $table->unique(['business_id', 'transaction_id'], 'damage_recoverables_business_transaction_unique');
                });
            }
        }

        if (Schema::hasTable('damage_recoverable_adjustments')) {
            // Drop purchase_invoice_no if purchase_transaction_id exists
            Schema::table('damage_recoverable_adjustments', function (Blueprint $table) {
                if (Schema::hasColumn('damage_recoverable_adjustments', 'purchase_invoice_no')) {
                    $table->dropColumn('purchase_invoice_no');
                }
            });

            $sm = Schema::getConnection()->getDoctrineSchemaManager();
            $indexes = array_map(function($idx){return $idx->getName();}, $sm->listTableIndexes('damage_recoverable_adjustments'));

            if (! in_array('damage_recoverable_adjustments_purchase_transaction_id_index', $indexes)) {
                Schema::table('damage_recoverable_adjustments', function (Blueprint $table) {
                    $table->index('purchase_transaction_id', 'damage_recoverable_adjustments_purchase_transaction_id_index');
                });
            }

            if (! in_array('damage_recoverable_adjustments_created_at_index', $indexes)) {
                Schema::table('damage_recoverable_adjustments', function (Blueprint $table) {
                    $table->index('created_at', 'damage_recoverable_adjustments_created_at_index');
                });
            }
        }

        // Add history table for audit of damage_amount changes
        if (! Schema::hasTable('damage_recoverable_histories')) {
            Schema::create('damage_recoverable_histories', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('damage_recoverable_id');
                $table->decimal('previous_damage_amount', 22, 4)->default(0);
                $table->decimal('new_damage_amount', 22, 4)->default(0);
                $table->unsignedBigInteger('changed_by')->nullable();
                $table->text('remarks')->nullable();
                $table->timestamps();

                $table->index('damage_recoverable_id');
                $table->index('created_at');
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
        if (Schema::hasTable('damage_recoverable_histories')) {
            Schema::dropIfExists('damage_recoverable_histories');
        }

        // Re-create purchase_invoice_no column if needed (no-op for safety)
        if (Schema::hasTable('damage_recoverable_adjustments')) {
            Schema::table('damage_recoverable_adjustments', function (Blueprint $table) {
                if (! Schema::hasColumn('damage_recoverable_adjustments', 'purchase_invoice_no')) {
                    $table->string('purchase_invoice_no')->nullable();
                }
            });
        }

        if (Schema::hasTable('damage_recoverables')) {
            Schema::table('damage_recoverables', function (Blueprint $table) {
                if (! Schema::hasColumn('damage_recoverables', 'status')) {
                    $table->string('status')->nullable();
                }
                // drop unique index
                $sm = Schema::getConnection()->getDoctrineSchemaManager();
                $indexes = array_map(function($idx){return $idx->getName();}, $sm->listTableIndexes('damage_recoverables'));
                if (in_array('damage_recoverables_business_transaction_unique', $indexes)) {
                    $table->dropUnique('damage_recoverables_business_transaction_unique');
                }
            });
        }
    }
}
