<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class CreateDamageRecoverableAdjustmentsAndMigrate extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('damage_recoverable_adjustments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('damage_recoverable_id');
            $table->unsignedBigInteger('purchase_transaction_id')->nullable();
            $table->string('purchase_invoice_no')->nullable();
            $table->decimal('adjusted_amount', 22, 4)->default(0);
            $table->dateTime('adjustment_date')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->index('damage_recoverable_id');
            $table->index('purchase_transaction_id');
        });

        // Migrate legacy adjusted_amount from damage_recoverables into adjustments
        if (Schema::hasTable('damage_recoverables')) {
            $rows = DB::table('damage_recoverables')->where('adjusted_amount', '>', 0)->get();
            foreach ($rows as $row) {
                DB::table('damage_recoverable_adjustments')->insert([
                    'damage_recoverable_id' => $row->id,
                    'purchase_transaction_id' => null,
                    'purchase_invoice_no' => null,
                    'adjusted_amount' => $row->adjusted_amount,
                    'adjustment_date' => $row->updated_at ?? $row->created_at ?? now(),
                    'created_by' => $row->created_by ?? null,
                    'remarks' => 'Migrated from legacy adjusted_amount',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Drop legacy adjusted_amount and remaining_amount columns
            Schema::table('damage_recoverables', function (Blueprint $table) {
                if (Schema::hasColumn('damage_recoverables', 'adjusted_amount')) {
                    $table->dropColumn('adjusted_amount');
                }
                if (Schema::hasColumn('damage_recoverables', 'remaining_amount')) {
                    $table->dropColumn('remaining_amount');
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
        // Add legacy columns back (nullable) to damage_recoverables
        if (Schema::hasTable('damage_recoverables')) {
            Schema::table('damage_recoverables', function (Blueprint $table) {
                if (! Schema::hasColumn('damage_recoverables', 'adjusted_amount')) {
                    $table->decimal('adjusted_amount', 22, 4)->default(0);
                }
                if (! Schema::hasColumn('damage_recoverables', 'remaining_amount')) {
                    $table->decimal('remaining_amount', 22, 4)->default(0);
                }
            });
        }

        Schema::dropIfExists('damage_recoverable_adjustments');
    }
}
