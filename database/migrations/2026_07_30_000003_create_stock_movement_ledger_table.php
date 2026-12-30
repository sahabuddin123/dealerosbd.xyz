<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateStockMovementLedgerTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Check if stock_movement_ledger table already exists
        if (!Schema::hasTable('stock_movement_ledger')) {
            Schema::create('stock_movement_ledger', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id');
                $table->unsignedBigInteger('location_id');
                $table->unsignedBigInteger('product_id');
                $table->unsignedBigInteger('variation_id')->nullable();
                $table->enum('movement_type', ['purchase', 'sale', 'return', 'damage', 'adjustment', 'transfer', 'opening_stock']);
                $table->string('reference_type')->nullable(); // e.g., 'product_return', 'product_damage', 'transaction'
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->decimal('quantity', 12, 4);
                $table->decimal('stock_before', 12, 4);
                $table->decimal('stock_after', 12, 4);
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by');
                $table->timestamps();

                // Foreign keys
                $table->foreign('business_id')->references('id')->on('business')->onDelete('cascade');
                $table->foreign('location_id')->references('id')->on('business_locations')->onDelete('cascade');
                $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
                $table->foreign('variation_id')->references('id')->on('variations')->onDelete('set null');
                $table->foreign('created_by')->references('id')->on('users')->onDelete('restrict');

                // Indexes
                $table->index(['business_id', 'location_id']);
                $table->index(['product_id', 'variation_id']);
                $table->index('movement_type');
                $table->index(['reference_type', 'reference_id']);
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
        Schema::dropIfExists('stock_movement_ledger');
    }
}
