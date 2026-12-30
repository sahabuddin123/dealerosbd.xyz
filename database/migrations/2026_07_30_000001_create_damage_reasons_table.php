<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDamageReasonsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('damage_reasons', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        // Insert default damage reasons
        DB::table('damage_reasons')->insert([
            ['name' => 'Broken', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Expired', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Leak', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Missing', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Customer Return Damage', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Manufacturing Damage', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Other', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('damage_reasons');
    }
}
