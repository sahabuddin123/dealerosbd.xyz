<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddForeignKeysAndConstraintsToDamageRecoverables extends Migration
{
    protected function foreignKeyExists($table, $column)
    {
        $sql = "SELECT COUNT(1) as cnt FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL";
        $res = DB::selectOne($sql, [$table, $column]);
        return ! empty($res) && ($res->cnt > 0);
    }
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('damage_recoverables')) {
            // Ensure transaction_id column exists
            Schema::table('damage_recoverables', function (Blueprint $table) {
                if (! Schema::hasColumn('damage_recoverables', 'transaction_id')) {
                    $table->unsignedBigInteger('transaction_id')->nullable();
                }
            });

            // Use information_schema to check existing indexes to avoid Doctrine DBAL dependency
            $db = DB::selectOne("SELECT COUNT(1) as cnt FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'damage_recoverables' AND INDEX_NAME = 'damage_recoverables_business_id_index'");
            if (empty($db) || (isset($db->cnt) && $db->cnt == 0)) {
                Schema::table('damage_recoverables', function (Blueprint $table) {
                    $table->index('business_id');
                });
            }

            $db2 = DB::selectOne("SELECT COUNT(1) as cnt FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'damage_recoverables' AND INDEX_NAME = 'damage_recoverables_transaction_id_index'");
            if (empty($db2) || (isset($db2->cnt) && $db2->cnt == 0)) {
                Schema::table('damage_recoverables', function (Blueprint $table) {
                    $table->index('transaction_id');
                });
            }
        }

        if (Schema::hasTable('damage_recoverable_adjustments')) {
            Schema::table('damage_recoverable_adjustments', function (Blueprint $table) {
                // foreign key to master (restrict delete to protect history)
                if (! $this->foreignKeyExists('damage_recoverable_adjustments', 'damage_recoverable_id')) {
                    $table->foreign('damage_recoverable_id')->references('id')->on('damage_recoverables')->onDelete('restrict');
                }

                // purchase_transaction_id -> transactions (set null on delete)
                if (Schema::hasColumn('damage_recoverable_adjustments', 'purchase_transaction_id')) {
                    if (! $this->foreignKeyExists('damage_recoverable_adjustments', 'purchase_transaction_id')) {
                        $table->foreign('purchase_transaction_id')->references('id')->on('transactions')->onDelete('set null');
                    }
                }
            });
        }

        if (Schema::hasTable('damage_recoverable_histories')) {
            Schema::table('damage_recoverable_histories', function (Blueprint $table) {
                if (! $this->foreignKeyExists('damage_recoverable_histories', 'damage_recoverable_id')) {
                    $table->foreign('damage_recoverable_id')->references('id')->on('damage_recoverables')->onDelete('cascade');
                }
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
            Schema::table('damage_recoverable_histories', function (Blueprint $table) {
                if ($this->foreignKeyExists('damage_recoverable_histories', 'damage_recoverable_id')) {
                    $table->dropForeign(['damage_recoverable_id']);
                }
            });
        }

        if (Schema::hasTable('damage_recoverable_adjustments')) {
            Schema::table('damage_recoverable_adjustments', function (Blueprint $table) {
                if ($this->foreignKeyExists('damage_recoverable_adjustments', 'damage_recoverable_id')) {
                    $table->dropForeign(['damage_recoverable_id']);
                }
                if ($this->foreignKeyExists('damage_recoverable_adjustments', 'purchase_transaction_id')) {
                    $table->dropForeign(['purchase_transaction_id']);
                }
            });
        }

        if (Schema::hasTable('damage_recoverables')) {
            Schema::table('damage_recoverables', function (Blueprint $table) {
                // drop indexes if needed
            });
        }
    }
}
