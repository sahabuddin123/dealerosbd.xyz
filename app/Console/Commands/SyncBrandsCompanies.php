<?php

namespace App\Console\Commands;

use App\Brands;
use App\Contact;
use App\DealershipCompany;
use App\Product;
use App\Utils\Util;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncBrandsCompanies extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dealership:sync-brands-companies {--business_id= : Sync only for a specific business ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchronize all Brands with Dealership Companies/Principals and Supplier Contacts, linking all products.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $business_id = $this->option('business_id');
        $commonUtil = new Util();

        $this->info('=====================================================');
        $this->info('Starting Brands, Companies & Suppliers Synchronization...');
        $this->info('=====================================================');

        $brands_query = Brands::query();
        if (!empty($business_id)) {
            $brands_query->where('business_id', $business_id);
        }
        $brands = $brands_query->get();
        $this->info("Found {$brands->count()} brand(s) to process.");

        $created_companies = 0;
        $updated_companies = 0;
        $linked_products = 0;
        $linked_suppliers = 0;

        foreach ($brands as $brand) {
            $b_id = $brand->business_id;
            $brand_name = trim($brand->name);

            // Find matching company by name
            $company = DealershipCompany::where('business_id', $b_id)
                ->where(function ($q) use ($brand_name) {
                    $q->where(DB::raw('LOWER(TRIM(name))'), strtolower($brand_name));
                })
                ->first();

            if (!$company) {
                // Generate short code
                $clean_code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $brand_name), 0, 4));
                if (empty($clean_code)) {
                    $clean_code = 'CO' . rand(10, 99);
                }

                $company = DealershipCompany::create([
                    'business_id' => $b_id,
                    'name' => $brand_name,
                    'code' => $clean_code,
                    'description' => $brand->description ?? null,
                    'is_active' => 1,
                    'created_by' => $brand->created_by ?? 1,
                    'default_commission_percent' => 0,
                    'credit_limit' => 0,
                ]);
                $created_companies++;
                $this->line("Created Dealership Company: [ID: {$company->id}] {$company->name}");
            } else {
                $updated_companies++;
            }

            // Ensure matching Supplier contact exists and is linked
            $supplier = null;
            if (!empty($company->supplier_id)) {
                $supplier = Contact::where('business_id', $b_id)
                    ->whereIn('type', ['supplier', 'both'])
                    ->find($company->supplier_id);
            }

            if (!$supplier) {
                $supplier = Contact::where('business_id', $b_id)
                    ->whereIn('type', ['supplier', 'both'])
                    ->where(function ($q) use ($brand_name) {
                        $q->where(DB::raw('LOWER(TRIM(name))'), strtolower($brand_name))
                          ->orWhere(DB::raw('LOWER(TRIM(supplier_business_name))'), strtolower($brand_name));
                    })
                    ->first();

                if (!$supplier) {
                    $ref_count = $commonUtil->setAndGetReferenceCount('contacts', $b_id);
                    $contact_id = $commonUtil->generateReferenceNumber('contacts', $ref_count, $b_id);

                    $supplier = Contact::create([
                        'business_id' => $b_id,
                        'type' => 'supplier',
                        'contact_id' => $contact_id,
                        'name' => $brand_name,
                        'supplier_business_name' => $brand_name,
                        'mobile' => !empty($company->mobile) ? $company->mobile : '',
                        'email' => $company->email ?? null,
                        'address_line_1' => $company->address ?? null,
                        'contact_status' => 'active',
                        'created_by' => $brand->created_by ?? 1,
                        'is_default' => 0,
                    ]);
                    $this->line("Created Supplier Contact: [ID: {$supplier->id}] {$supplier->name}");
                }

                $company->supplier_id = $supplier->id;
                $company->save();
                $linked_suppliers++;
            }

            // Link brand to company
            if ($brand->company_id != $company->id) {
                $brand->company_id = $company->id;
                $brand->save();
            }

            // Link all products with this brand_id to this company_id
            $affected = Product::where('business_id', $b_id)
                ->where('brand_id', $brand->id)
                ->where(function ($q) use ($company) {
                    $q->whereNull('company_id')
                      ->orWhere('company_id', '!=', $company->id);
                })
                ->update(['company_id' => $company->id]);

            $linked_products += $affected;
        }

        // Also check if any DealershipCompany exists without a matching Brand or Supplier
        $companies_query = DealershipCompany::query();
        if (!empty($business_id)) {
            $companies_query->where('business_id', $business_id);
        }
        $companies = $companies_query->get();

        foreach ($companies as $comp) {
            $b_id = $comp->business_id;
            $comp_name = trim($comp->name);

            $brand = Brands::where('business_id', $b_id)
                ->where(function ($q) use ($comp_name) {
                    $q->where(DB::raw('LOWER(TRIM(name))'), strtolower($comp_name));
                })
                ->first();

            if (!$brand) {
                $brand = Brands::create([
                    'business_id' => $b_id,
                    'name' => $comp_name,
                    'description' => $comp->description,
                    'created_by' => $comp->created_by ?? 1,
                    'company_id' => $comp->id,
                ]);
                $this->line("Created matching Brand: [ID: {$brand->id}] {$brand->name}");
            } elseif ($brand->company_id != $comp->id) {
                $brand->company_id = $comp->id;
                $brand->save();
            }

            // Ensure matching Supplier
            $supplier = null;
            if (!empty($comp->supplier_id)) {
                $supplier = Contact::where('business_id', $b_id)->whereIn('type', ['supplier', 'both'])->find($comp->supplier_id);
            }
            if (!$supplier) {
                $supplier = Contact::where('business_id', $b_id)
                    ->whereIn('type', ['supplier', 'both'])
                    ->where(function ($q) use ($comp_name) {
                        $q->where(DB::raw('LOWER(TRIM(name))'), strtolower($comp_name))
                          ->orWhere(DB::raw('LOWER(TRIM(supplier_business_name))'), strtolower($comp_name));
                    })
                    ->first();

                if (!$supplier) {
                    $ref_count = $commonUtil->setAndGetReferenceCount('contacts', $b_id);
                    $contact_id = $commonUtil->generateReferenceNumber('contacts', $ref_count, $b_id);

                    $supplier = Contact::create([
                        'business_id' => $b_id,
                        'type' => 'supplier',
                        'contact_id' => $contact_id,
                        'name' => $comp_name,
                        'supplier_business_name' => $comp_name,
                        'mobile' => !empty($comp->mobile) ? $comp->mobile : '',
                        'email' => $comp->email ?? null,
                        'address_line_1' => $comp->address ?? null,
                        'contact_status' => 'active',
                        'created_by' => $comp->created_by ?? 1,
                        'is_default' => 0,
                    ]);
                }

                $comp->supplier_id = $supplier->id;
                $comp->save();
            }

            // Link products having company_id to this brand_id if brand_id is null
            Product::where('business_id', $b_id)
                ->where('company_id', $comp->id)
                ->whereNull('brand_id')
                ->update(['brand_id' => $brand->id]);
        }

        $this->info('=====================================================');
        $this->info("SUCCESS! Created Companies: {$created_companies}, Synced Companies: {$updated_companies}, Suppliers linked: {$linked_suppliers}, Products linked: {$linked_products}");
        $this->info('All Brands, Dealership Companies, and Suppliers are now 100% synchronized.');
        $this->info('=====================================================');

        return 0;
    }
}
