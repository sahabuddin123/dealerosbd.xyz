<?php

namespace App\Console\Commands;

use App\Contact;
use App\Transaction;
use App\User;
use App\Utils\Util;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SyncDsrCustomers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dealership:sync-dsr-customers {--business_id= : Sync only for a specific business ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Convert all existing customers into DSR (Dealer Sales Representative) users and sync contacts (except Walk-in Customer).';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $business_id = $this->option('business_id');

        $this->info('=====================================================');
        $this->info('Starting Customers to DSR Conversion & Sync...');
        $this->info('=====================================================');

        // 1. Fetch all customers except Walk-In Customer
        $query = Contact::whereIn('type', ['customer', 'both'])
            ->where(function ($q) {
                $q->whereNull('is_default')->orWhere('is_default', 0);
            })
            ->where(function ($q) {
                $q->whereRaw('LOWER(name) NOT LIKE ?', ['%walk-in%'])
                  ->whereRaw('LOWER(name) NOT LIKE ?', ['%walk in%'])
                  ->whereRaw('LOWER(name) NOT LIKE ?', ['%walkin%']);
            });

        if (!empty($business_id)) {
            $query->where('business_id', $business_id);
        }

        $customers = $query->get();
        $this->info("Found {$customers->count()} eligible customer(s) to convert to DSR.");

        $created_count = 0;
        $updated_count = 0;

        foreach ($customers as $customer) {
            $b_id = $customer->business_id;
            $raw_name = trim($customer->name);
            $prefix = $customer->prefix ?? 'Mr.';
            $first_name = $customer->first_name;
            $last_name = $customer->last_name;

            if (empty($first_name)) {
                $name_parts = preg_split('/\s+/', $raw_name);
                if (count($name_parts) == 1) {
                    $first_name = $name_parts[0];
                    $last_name = '';
                } else {
                    $first_name = $name_parts[0];
                    $last_name = implode(' ', array_slice($name_parts, 1));
                }
            }

            // Route from city or address
            $route = $customer->city;
            if (!empty($customer->address_line_1)) {
                $route = !empty($route) ? $route . ', ' . $customer->address_line_1 : $customer->address_line_1;
            }
            if (empty($route) && !empty($customer->supplier_business_name)) {
                $route = $customer->supplier_business_name;
            }

            // Check if DSR user already exists for this contact
            $dsr_user = User::where('business_id', $b_id)
                ->where(function ($q) use ($customer, $raw_name, $first_name) {
                    if (!empty($customer->mobile)) {
                        $q->where('contact_number', $customer->mobile);
                    }
                    $q->orWhere(function ($subQ) use ($raw_name, $first_name) {
                        $subQ->where(DB::raw("TRIM(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,'')))"), $raw_name)
                             ->orWhere('first_name', $first_name);
                    });
                })
                ->first();

            if ($dsr_user) {
                // Update to DSR
                $dsr_user->is_dsr = 1;
                $dsr_user->is_cmmsn_agnt = 1;
                if (empty($dsr_user->contact_number) && !empty($customer->mobile)) {
                    $dsr_user->contact_number = $customer->mobile;
                }
                if (empty($dsr_user->assigned_routes) && !empty($route)) {
                    $dsr_user->assigned_routes = $route;
                }
                if (empty($dsr_user->address_line_1) && !empty($customer->address_line_1)) {
                    $dsr_user->address_line_1 = $customer->address_line_1;
                }
                $dsr_user->save();
                $updated_count++;
                $this->line("Updated existing user to DSR: [User ID: {$dsr_user->id}] {$dsr_user->first_name} {$dsr_user->last_name}");
            } else {
                // Generate clean unique username
                $clean_name = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $first_name));
                if (empty($clean_name)) {
                    $clean_name = 'dsr';
                }
                $username = $clean_name . '_' . rand(100, 999);
                while (User::where('username', $username)->exists()) {
                    $username = $clean_name . '_' . rand(1000, 9999);
                }

                $email = !empty($customer->email) ? $customer->email : null;
                if (!empty($email) && User::where('email', $email)->exists()) {
                    $email = null;
                }

                $dsr_user = User::create([
                    'business_id' => $b_id,
                    'surname' => $prefix,
                    'first_name' => $first_name,
                    'last_name' => $last_name,
                    'username' => $username,
                    'email' => $email,
                    'password' => Hash::make(rand(100000, 999999)),
                    'contact_number' => $customer->mobile,
                    'address_line_1' => $customer->address_line_1,
                    'user_type' => 'user',
                    'is_dsr' => 1,
                    'is_cmmsn_agnt' => 1,
                    'cmmsn_percent' => 0,
                    'dsr_target' => 0,
                    'assigned_routes' => $route,
                    'status' => 'active',
                    'allow_login' => 0,
                ]);

                $created_count++;
                $this->line("Converted Customer to new DSR User: [User ID: {$dsr_user->id}] {$dsr_user->first_name} {$dsr_user->last_name} (Username: {$username})");
            }

            // Link existing transactions for this customer to this DSR user
            Transaction::where('business_id', $b_id)
                ->where('contact_id', $customer->id)
                ->whereNull('dsr_user_id')
                ->update([
                    'dsr_user_id' => $dsr_user->id,
                    'commission_agent' => $dsr_user->id
                ]);
        }

        $this->info('=====================================================');
        $this->info("SUCCESS! Total Converted/Created: {$created_count}, Total Updated: {$updated_count}");
        $this->info('All customer records have now been mapped to DSR representatives.');
        $this->info('=====================================================');

        return 0;
    }
}
