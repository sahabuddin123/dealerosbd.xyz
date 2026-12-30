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
        if (Schema::hasTable('dealership_claim_settlements')) {
            Schema::table('dealership_claim_settlements', function (Blueprint $table) {
                if (!Schema::hasColumn('dealership_claim_settlements', 'bank_name')) {
                    $table->string('bank_name', 100)->nullable()->after('payment_account_id');
                }
                if (!Schema::hasColumn('dealership_claim_settlements', 'provider')) {
                    $table->string('provider', 50)->nullable()->after('bank_name'); // bkash, nagad, rocket, upay, other
                }
                if (!Schema::hasColumn('dealership_claim_settlements', 'credit_note_number')) {
                    $table->string('credit_note_number', 100)->nullable()->after('provider');
                }
                if (!Schema::hasColumn('dealership_claim_settlements', 'credit_note_date')) {
                    $table->date('credit_note_date')->nullable()->after('credit_note_number');
                }
                if (!Schema::hasColumn('dealership_claim_settlements', 'expiry_date')) {
                    $table->date('expiry_date')->nullable()->after('credit_note_date');
                }
                if (!Schema::hasColumn('dealership_claim_settlements', 'applied_at')) {
                    $table->dateTime('applied_at')->nullable()->after('expiry_date');
                }
                if (!Schema::hasColumn('dealership_claim_settlements', 'applied_by')) {
                    $table->unsignedInteger('applied_by')->nullable()->after('applied_at');
                }
                if (!Schema::hasColumn('dealership_claim_settlements', 'confirmed_at')) {
                    $table->dateTime('confirmed_at')->nullable()->after('applied_by');
                }
                if (!Schema::hasColumn('dealership_claim_settlements', 'confirmed_by')) {
                    $table->unsignedInteger('confirmed_by')->nullable()->after('confirmed_at');
                }
                if (!Schema::hasColumn('dealership_claim_settlements', 'grn_reference')) {
                    $table->string('grn_reference', 100)->nullable()->after('confirmed_by');
                }
                if (!Schema::hasColumn('dealership_claim_settlements', 'items_detail')) {
                    $table->text('items_detail')->nullable()->after('grn_reference');
                }
                if (!Schema::hasColumn('dealership_claim_settlements', 'claim_start_date')) {
                    $table->date('claim_start_date')->nullable()->after('items_detail');
                }
                if (!Schema::hasColumn('dealership_claim_settlements', 'claim_end_date')) {
                    $table->date('claim_end_date')->nullable()->after('claim_start_date');
                }
            });
        }

        if (!Schema::hasTable('dealership_claim_settlement_items')) {
            Schema::create('dealership_claim_settlement_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('settlement_id')->index();
                $table->unsignedInteger('product_id')->index();
                $table->unsignedInteger('variation_id')->nullable()->index();
                $table->decimal('quantity', 22, 4)->default(0);
                $table->decimal('unit_price', 22, 4)->default(0);
                $table->decimal('total_amount', 22, 4)->default(0);
                $table->string('notes')->nullable();
                $table->timestamps();

                $table->foreign('settlement_id')->references('id')->on('dealership_claim_settlements')->onDelete('cascade');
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
        Schema::dropIfExists('dealership_claim_settlement_items');

        if (Schema::hasTable('dealership_claim_settlements')) {
            Schema::table('dealership_claim_settlements', function (Blueprint $table) {
                $columns = [
                    'bank_name', 'provider', 'credit_note_number', 'credit_note_date',
                    'expiry_date', 'applied_at', 'applied_by', 'confirmed_at',
                    'confirmed_by', 'grn_reference', 'items_detail', 'claim_start_date', 'claim_end_date'
                ];
                foreach ($columns as $column) {
                    if (Schema::hasColumn('dealership_claim_settlements', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
