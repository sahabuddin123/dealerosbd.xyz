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
        // 1. Create dealership_companies table
        if (! Schema::hasTable('dealership_companies')) {
            Schema::create('dealership_companies', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('business_id')->index();
                $table->string('name');
                $table->string('code')->nullable()->index();
                $table->unsignedInteger('supplier_id')->nullable()->index();
                $table->string('contact_person')->nullable();
                $table->string('mobile')->nullable();
                $table->string('email')->nullable();
                $table->text('address')->nullable();
                $table->decimal('default_commission_percent', 5, 2)->default(0);
                $table->decimal('credit_limit', 22, 4)->default(0);
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(1);
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // 2. Add columns to users table for DSR management
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'is_dsr')) {
                $table->boolean('is_dsr')->default(0)->after('user_type');
            }
            if (! Schema::hasColumn('users', 'assigned_company_ids')) {
                $table->text('assigned_company_ids')->nullable()->after('is_dsr');
            }
            if (! Schema::hasColumn('users', 'assigned_routes')) {
                $table->text('assigned_routes')->nullable()->after('assigned_company_ids');
            }
            if (! Schema::hasColumn('users', 'dsr_target')) {
                $table->decimal('dsr_target', 22, 4)->default(0)->after('assigned_routes');
            }
        });

        // 3. Add columns to variations table for MRP, DP, TP price tiers
        Schema::table('variations', function (Blueprint $table) {
            if (! Schema::hasColumn('variations', 'mrp')) {
                $table->decimal('mrp', 22, 4)->default(0)->after('default_purchase_price');
            }
            if (! Schema::hasColumn('variations', 'dp')) {
                $table->decimal('dp', 22, 4)->default(0)->after('mrp');
            }
            if (! Schema::hasColumn('variations', 'tp')) {
                $table->decimal('tp', 22, 4)->default(0)->after('dp');
            }
        });

        // 4. Add company_id to products
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'company_id')) {
                $table->unsignedBigInteger('company_id')->nullable()->index()->after('brand_id');
            }
        });

        // 5. Add company_id to brands
        Schema::table('brands', function (Blueprint $table) {
            if (! Schema::hasColumn('brands', 'company_id')) {
                $table->unsignedBigInteger('company_id')->nullable()->index()->after('business_id');
            }
        });

        // 6. Add dealership fields to transactions
        Schema::table('transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('transactions', 'company_id')) {
                $table->unsignedBigInteger('company_id')->nullable()->index()->after('location_id');
            }
            if (! Schema::hasColumn('transactions', 'dsr_user_id')) {
                $table->unsignedInteger('dsr_user_id')->nullable()->index()->after('commission_agent');
            }
            if (! Schema::hasColumn('transactions', 'price_type')) {
                $table->string('price_type', 20)->default('tp')->after('dsr_user_id');
            }
        });

        // 7. Add dealership fields to transaction_sell_lines
        Schema::table('transaction_sell_lines', function (Blueprint $table) {
            if (! Schema::hasColumn('transaction_sell_lines', 'company_id')) {
                $table->unsignedBigInteger('company_id')->nullable()->index()->after('transaction_id');
            }
            if (! Schema::hasColumn('transaction_sell_lines', 'price_type')) {
                $table->string('price_type', 20)->default('tp')->after('unit_price');
            }
            if (! Schema::hasColumn('transaction_sell_lines', 'mrp')) {
                $table->decimal('mrp', 22, 4)->default(0)->after('price_type');
            }
            if (! Schema::hasColumn('transaction_sell_lines', 'dp')) {
                $table->decimal('dp', 22, 4)->default(0)->after('mrp');
            }
            if (! Schema::hasColumn('transaction_sell_lines', 'tp')) {
                $table->decimal('tp', 22, 4)->default(0)->after('dp');
            }
        });

        // 8. Create dealership_claims table
        if (! Schema::hasTable('dealership_claims')) {
            Schema::create('dealership_claims', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('business_id')->index();
                $table->string('claim_no')->index();
                $table->unsignedBigInteger('company_id')->index();
                $table->unsignedInteger('transaction_id')->nullable()->index();
                $table->unsignedInteger('contact_id')->nullable()->index();
                $table->unsignedInteger('dsr_user_id')->nullable()->index();
                $table->string('claim_type', 30)->default('damage'); // damage, expiry, breakage, company_return, special_rebate
                $table->decimal('total_claim_amount', 22, 4)->default(0);
                $table->decimal('settled_amount', 22, 4)->default(0);
                $table->string('status', 20)->default('pending'); // pending, approved, rejected, settled
                $table->date('claim_date')->nullable();
                $table->date('settlement_date')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // 9. Create dealership_claim_lines table
        if (! Schema::hasTable('dealership_claim_lines')) {
            Schema::create('dealership_claim_lines', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('claim_id')->index();
                $table->unsignedInteger('product_id')->index();
                $table->unsignedInteger('variation_id')->index();
                $table->decimal('quantity', 22, 4)->default(0);
                $table->decimal('unit_price', 22, 4)->default(0);
                $table->decimal('total_amount', 22, 4)->default(0);
                $table->string('reason')->nullable();
                $table->timestamps();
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
        Schema::dropIfExists('dealership_claim_lines');
        Schema::dropIfExists('dealership_claims');
        Schema::dropIfExists('dealership_companies');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_dsr', 'assigned_company_ids', 'assigned_routes', 'dsr_target']);
        });

        Schema::table('variations', function (Blueprint $table) {
            $table->dropColumn(['mrp', 'dp', 'tp']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['company_id']);
        });

        Schema::table('brands', function (Blueprint $table) {
            $table->dropColumn(['company_id']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['company_id', 'dsr_user_id', 'price_type']);
        });

        Schema::table('transaction_sell_lines', function (Blueprint $table) {
            $table->dropColumn(['company_id', 'price_type', 'mrp', 'dp', 'tp']);
        });
    }
};
