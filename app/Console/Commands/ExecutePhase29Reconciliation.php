<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Product;
use App\Variation;
use App\VariationLocationDetails;
use App\PurchaseLine;
use App\TransactionSellLine;
use App\StockAdjustmentLine;
use App\Transaction;
use App\Utils\TransactionUtil;
use App\Utils\ContactUtil;
use Illuminate\Support\Facades\DB;

class ExecutePhase29Reconciliation extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventory:execute-phase29-reconciliation 
                            {--business_id=3 : Business ID} 
                            {--location_id=3 : Location ID} 
                            {--dry-run : Run preflight and simulation only without committing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Executes safe, atomic ledger-only reconciliation of the remaining 17 physical shrinkage variations (Phase 29)';

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $business_id = (int)$this->option('business_id');
        $location_id = (int)$this->option('location_id');
        $dry_run = (bool)$this->option('dry-run');

        $this->info("=================================================================================");
        $this->info("PHASE 29 — FINAL LEDGER-ONLY RECONCILIATION OF REMAINING 17 MISMATCHES");
        $this->info("Business ID: {$business_id} | Location ID: {$location_id} | Mode: " . ($dry_run ? "DRY RUN" : "LIVE ATOMIC EXECUTION"));
        $this->info("=================================================================================\n");

        if ($business_id !== 3 || $location_id !== 3) {
            $this->error("Safety Error: Command is strictly authorized only for Business 3 / Location 3.");
            return 1;
        }

        // 17 Authorized variations and their expected shortages
        $authorized_targets = [
            '0064' => 170.0,
            '0071' => 344.0,
            '0072' => 147.0,
            '0094' => 54.0,
            '0096' => 1730.0,
            '0160' => 88.0,
            '0162' => 66.0,
            '0165' => 139.0,
            '0204' => 674.0,
            '0241' => 90.0,
            '0259' => 4.0,
            '0450' => 60.0,
            '0454' => 852.0,
            '0473' => 80.0,
            '0475' => 151.0,
            '0481' => 2210.0,
            '0502' => 102.0,
        ];

        $total_authorized = array_sum($authorized_targets);
        if (abs($total_authorized - 6961.0) > 0.0001) {
            $this->error("Safety Error: Authorized total does not equal 6961.00 pcs exactly. Aborting.");
            return 1;
        }

        $ref_no = 'SA-RECON-2026-0003';
        $ref_exists = Transaction::where('business_id', $business_id)->where('ref_no', $ref_no)->exists();
        if ($ref_exists) {
            $ref_no = 'SA-RECON-2026-' . str_pad(Transaction::where('business_id', $business_id)->where('type', 'stock_adjustment')->count() + 1, 4, '0', STR_PAD_LEFT);
        }

        // Preflight & Baseline Capture
        $this->info("--- STEP 1: PREFLIGHT VALIDATION (17 VARIATIONS) ---");

        $baseline_data = [];
        $preflight_failures = 0;

        foreach ($authorized_targets as $sku => $auth_qty) {
            $p = Product::where('sku', $sku)->where('business_id', $business_id)->first();
            if (!$p) {
                $this->error("Preflight Error: SKU {$sku} not found.");
                $preflight_failures++;
                continue;
            }

            $v = Variation::where('product_id', $p->id)->first();
            $vid = $v->id;
            $vld = VariationLocationDetails::where('variation_id', $vid)->where('location_id', $location_id)->first();
            $vld_stock = (float)($vld->qty_available ?? 0);

            // Reconstruct Expected Ledger
            $opening = (float) PurchaseLine::join('transactions as t', 'purchase_lines.transaction_id', '=', 't.id')
                ->where('purchase_lines.variation_id', $vid)->where('t.location_id', $location_id)->where('t.type', 'opening_stock')->sum('purchase_lines.quantity');
            $purch = (float) PurchaseLine::join('transactions as t', 'purchase_lines.transaction_id', '=', 't.id')
                ->where('purchase_lines.variation_id', $vid)->where('t.location_id', $location_id)->where('t.type', 'purchase')->where('t.status', 'received')->sum('purchase_lines.quantity');
            $transfer_in = (float) PurchaseLine::join('transactions as t', 'purchase_lines.transaction_id', '=', 't.id')
                ->where('purchase_lines.variation_id', $vid)->where('t.location_id', $location_id)->where('t.type', 'transfer')->where('t.status', 'received')->sum('purchase_lines.quantity');
            $transfer_out = (float) TransactionSellLine::join('transactions as t', 'transaction_sell_lines.transaction_id', '=', 't.id')
                ->where('transaction_sell_lines.variation_id', $vid)->where('t.location_id', $location_id)->where('t.type', 'transfer')->where('t.status', 'final')->sum('transaction_sell_lines.quantity');
            $sales_gross = (float) TransactionSellLine::join('transactions as t', 'transaction_sell_lines.transaction_id', '=', 't.id')
                ->where('transaction_sell_lines.variation_id', $vid)->where('t.location_id', $location_id)->where('t.type', 'sell')->where('t.status', 'final')->sum('transaction_sell_lines.quantity');
            $sales_ret = (float) TransactionSellLine::join('transactions as t', 'transaction_sell_lines.transaction_id', '=', 't.id')
                ->where('transaction_sell_lines.variation_id', $vid)->where('t.location_id', $location_id)->where('t.type', 'sell')->where('t.status', 'final')->sum('transaction_sell_lines.quantity_returned');
            $adj = (float) StockAdjustmentLine::join('transactions as t', 'stock_adjustment_lines.transaction_id', '=', 't.id')
                ->where('stock_adjustment_lines.variation_id', $vid)->where('t.location_id', $location_id)->where('t.type', 'stock_adjustment')->sum('stock_adjustment_lines.quantity');

            $expected_ledger = $opening + $purch + $transfer_in + $sales_ret - ($sales_gross + $transfer_out + $adj);
            $shortage = $expected_ledger - $vld_stock;

            if (abs($shortage - $auth_qty) > 0.0001) {
                $this->error("Preflight Mismatch on SKU {$sku}: Expected Shortage {$shortage} != Authorized {$auth_qty}");
                $preflight_failures++;
            }

            // Purchase lots
            $pls = PurchaseLine::where('variation_id', $vid)
                ->join('transactions as t', 'purchase_lines.transaction_id', '=', 't.id')
                ->where('t.location_id', $location_id)
                ->select('purchase_lines.*')
                ->get();
            $lot_avail = (float)$pls->sum('quantity') - (float)$pls->sum('quantity_sold') - (float)$pls->sum('quantity_adjusted');

            $baseline_data[$sku] = [
                'product_id' => $p->id,
                'variation_id' => $vid,
                'sku' => $sku,
                'name' => $p->name,
                'vld_stock' => $vld_stock,
                'expected_ledger' => $expected_ledger,
                'shortage' => $shortage,
                'auth_qty' => $auth_qty,
                'lot_avail' => $lot_avail,
                'unit_price' => (float)($v->default_purchase_price ?? 0)
            ];

            $this->line(sprintf(
                "SKU %-5s | %-24s | VLD: %9.2f | Exp: %9.2f | Shortage: %7.2f | Auth: %7.2f | LotAvail: %9.2f | %s",
                $sku,
                substr($p->name, 0, 24),
                $vld_stock,
                $expected_ledger,
                $shortage,
                $auth_qty,
                $lot_avail,
                abs($shortage - $auth_qty) < 0.0001 ? '[MATCH]' : '[MISMATCH]'
            ));
        }

        if ($preflight_failures > 0) {
            $this->error("Safety Error: Preflight failed with {$preflight_failures} errors. Aborting.");
            return 1;
        }

        $this->info("Preflight 100% Passed. Total Authorized: {$total_authorized} pcs across 17 variations.\n");

        if ($dry_run) {
            $this->info("DRY RUN MODE: Completed preflight without database modification.");
            return 0;
        }

        // Global Fingerprints Before Execution
        $fp_before = [
            'vld_count' => DB::table('variation_location_details')->count(),
            'vld_qty_sum' => (float)DB::table('variation_location_details')->where('location_id', $location_id)->sum('qty_available'),
            'pls_count' => DB::table('purchase_lines')->count(),
            'pls_sold_sum' => (float)DB::table('purchase_lines')->sum('quantity_sold'),
            'pls_adj_sum' => (float)DB::table('purchase_lines')->sum('quantity_adjusted'),
            'tsl_count' => DB::table('transaction_sell_lines')->count(),
            'tslpl_count' => DB::table('transaction_sell_lines_purchase_lines')->count(),
            'trans_count' => DB::table('transactions')->count(),
            'sal_count' => DB::table('stock_adjustment_lines')->count(),
            'contacts_count' => DB::table('contacts')->count(),
            'payments_count' => DB::table('transaction_payments')->count()
        ];

        $tu = new TransactionUtil();
        $p30_before = $tu->getProfitLossDetails(3, 3, '2026-08-30', '2026-08-30');

        $cu = new ContactUtil();
        $c57_due_before = $cu->getContactDue(57, 3);
        if (abs($c57_due_before - 636.0) > 0.01) {
            $this->error("Pre-execution Error: Customer 57 due is {$c57_due_before}, expected 636.00.");
            return 1;
        }

        $this->info("--- STEP 2: ATOMIC DATABASE EXECUTION ---");

        try {
            DB::beginTransaction();

            $admin_user_id = 3;

            // 1. Create Transaction Header
            $transaction_data = [
                'type' => 'stock_adjustment',
                'sub_type' => 'ledger_recon',
                'status' => 'completed',
                'business_id' => $business_id,
                'location_id' => $location_id,
                'ref_no' => $ref_no,
                'transaction_date' => \Carbon\Carbon::now()->toDateTimeString(),
                'adjustment_type' => 'normal',
                'total_amount_recovered' => 0.0000,
                'final_total' => 0.0000,
                'total_before_tax' => 0.0000,
                'tax_amount' => 0.0000,
                'discount_amount' => 0.0000,
                'additional_notes' => 'Verified physical stock shrinkage — Phase 29 final ledger reconciliation of remaining 17 variations. Historical warehouse shrinkage already reflected in physical VLD; ledger-only reconciliation. No physical stock decrement. No purchase-lot mapping.',
                'created_by' => $admin_user_id,
                'created_at' => \Carbon\Carbon::now(),
                'updated_at' => \Carbon\Carbon::now()
            ];

            $transaction_id = DB::table('transactions')->insertGetId($transaction_data);

            // 2. Create 17 Stock Adjustment Lines
            $lines_to_insert = [];
            $total_lines_qty = 0;

            foreach ($baseline_data as $item) {
                $lines_to_insert[] = [
                    'transaction_id' => $transaction_id,
                    'product_id' => $item['product_id'],
                    'variation_id' => $item['variation_id'],
                    'quantity' => $item['auth_qty'],
                    'unit_price' => 0.0000,
                    'secondary_unit_quantity' => 0.0000,
                    'lot_no_line_id' => null,
                    'created_at' => \Carbon\Carbon::now(),
                    'updated_at' => \Carbon\Carbon::now()
                ];
                $total_lines_qty += $item['auth_qty'];
            }

            DB::table('stock_adjustment_lines')->insert($lines_to_insert);

            $this->info("Transaction Header Created: ID={$transaction_id}, Ref={$ref_no}");
            $this->info("Stock Adjustment Lines Inserted: " . count($lines_to_insert) . " lines, Total Qty={$total_lines_qty} pcs");

            // CRITICAL INVARIANT CHECKS BEFORE COMMIT:
            // 1. Verify VLD has NOT changed
            $vld_qty_now = (float)DB::table('variation_location_details')->where('location_id', $location_id)->sum('qty_available');
            if (abs($vld_qty_now - $fp_before['vld_qty_sum']) > 0.0001) {
                throw new \Exception("CRITICAL INVARIANT VIOLATION: VLD qty sum changed from {$fp_before['vld_qty_sum']} to {$vld_qty_now}.");
            }

            // 2. Verify purchase_lines have NOT changed
            $pls_sold_now = (float)DB::table('purchase_lines')->sum('quantity_sold');
            $pls_adj_now = (float)DB::table('purchase_lines')->sum('quantity_adjusted');
            if (abs($pls_sold_now - $fp_before['pls_sold_sum']) > 0.0001 || abs($pls_adj_now - $fp_before['pls_adj_sum']) > 0.0001) {
                throw new \Exception("CRITICAL INVARIANT VIOLATION: purchase_lines sold/adjusted sum modified.");
            }

            // 3. Verify TSLPL has NOT changed
            $tslpl_count_now = DB::table('transaction_sell_lines_purchase_lines')->count();
            if ($tslpl_count_now !== $fp_before['tslpl_count']) {
                throw new \Exception("CRITICAL INVARIANT VIOLATION: TSLPL row count changed.");
            }

            // 4. Verify Accounting Benchmark Unchanged
            $p30_after = $tu->getProfitLossDetails(3, 3, '2026-08-30', '2026-08-30');
            if (abs($p30_after['net_profit'] - $p30_before['net_profit']) > 0.0001 ||
                abs($p30_after['gross_profit'] - $p30_before['gross_profit']) > 0.0001) {
                throw new \Exception("CRITICAL INVARIANT VIOLATION: P&L Net Profit changed from {$p30_before['net_profit']} to {$p30_after['net_profit']}.");
            }

            // 5. Verify Post-Adjustment Expected Ledger on all 17 SKUs
            foreach ($baseline_data as $item) {
                $vid = $item['variation_id'];
                $exp_after = $item['expected_ledger'] - $item['auth_qty'];
                $vld_after = (float)DB::table('variation_location_details')->where('variation_id', $vid)->where('location_id', $location_id)->value('qty_available');
                $var_after = $vld_after - $exp_after;

                if (abs($var_after) > 0.0001) {
                    throw new \Exception("CRITICAL INVARIANT VIOLATION: Post-reconciliation variance on SKU {$item['sku']} is {$var_after} (VLD={$vld_after}, Exp={$exp_after}).");
                }
            }

            DB::commit();
            $this->info("--- ATOMIC TRANSACTION COMMITTED SUCCESSFULLY ---\n");

        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("FATAL EXECUTION FAILURE: " . $e->getMessage());
            $this->error("DATABASE ROLLED BACK TO EXACT ORIGINAL STATE.");
            return 1;
        }

        // Post-Flight Verification Report
        $this->info("--- STEP 3: POST-RECONCILIATION VERIFICATION (17 VARIATIONS) ---");
        $results = [];
        foreach ($baseline_data as $item) {
            $vid = $item['variation_id'];
            $vld_now = (float)DB::table('variation_location_details')->where('variation_id', $vid)->where('location_id', $location_id)->value('qty_available');

            // Recompute expected ledger from DB
            $opening = (float) PurchaseLine::join('transactions as t', 'purchase_lines.transaction_id', '=', 't.id')
                ->where('purchase_lines.variation_id', $vid)->where('t.location_id', $location_id)->where('t.type', 'opening_stock')->sum('purchase_lines.quantity');
            $purch = (float) PurchaseLine::join('transactions as t', 'purchase_lines.transaction_id', '=', 't.id')
                ->where('purchase_lines.variation_id', $vid)->where('t.location_id', $location_id)->where('t.type', 'purchase')->where('t.status', 'received')->sum('purchase_lines.quantity');
            $transfer_in = (float) PurchaseLine::join('transactions as t', 'purchase_lines.transaction_id', '=', 't.id')
                ->where('purchase_lines.variation_id', $vid)->where('t.location_id', $location_id)->where('t.type', 'transfer')->where('t.status', 'received')->sum('purchase_lines.quantity');
            $transfer_out = (float) TransactionSellLine::join('transactions as t', 'transaction_sell_lines.transaction_id', '=', 't.id')
                ->where('transaction_sell_lines.variation_id', $vid)->where('t.location_id', $location_id)->where('t.type', 'transfer')->where('t.status', 'final')->sum('transaction_sell_lines.quantity');
            $sales_gross = (float) TransactionSellLine::join('transactions as t', 'transaction_sell_lines.transaction_id', '=', 't.id')
                ->where('transaction_sell_lines.variation_id', $vid)->where('t.location_id', $location_id)->where('t.type', 'sell')->where('t.status', 'final')->sum('transaction_sell_lines.quantity');
            $sales_ret = (float) TransactionSellLine::join('transactions as t', 'transaction_sell_lines.transaction_id', '=', 't.id')
                ->where('transaction_sell_lines.variation_id', $vid)->where('t.location_id', $location_id)->where('t.type', 'sell')->where('t.status', 'final')->sum('transaction_sell_lines.quantity_returned');
            $adj_now = (float) StockAdjustmentLine::join('transactions as t', 'stock_adjustment_lines.transaction_id', '=', 't.id')
                ->where('stock_adjustment_lines.variation_id', $vid)->where('t.location_id', $location_id)->where('t.type', 'stock_adjustment')->sum('stock_adjustment_lines.quantity');

            $exp_now = $opening + $purch + $transfer_in + $sales_ret - ($sales_gross + $transfer_out + $adj_now);
            $var_now = $vld_now - $exp_now;

            // Purchase lot available now
            $pls = PurchaseLine::where('variation_id', $vid)
                ->join('transactions as t', 'purchase_lines.transaction_id', '=', 't.id')
                ->where('t.location_id', $location_id)
                ->select('purchase_lines.*')
                ->get();
            $lot_avail_now = (float)$pls->sum('quantity') - (float)$pls->sum('quantity_sold') - (float)$pls->sum('quantity_adjusted');

            $this->line(sprintf(
                "SKU %-5s | BeforeVLD: %9.2f | AfterVLD: %9.2f | BeforeExp: %9.2f | AfterExp: %9.2f | LotAvail: %9.2f | FinalVar: %5.2f | %s",
                $item['sku'],
                $item['vld_stock'],
                $vld_now,
                $item['expected_ledger'],
                $exp_now,
                $lot_avail_now,
                $var_now,
                abs($var_now) < 0.0001 ? '[EXACT 0.00]' : '[MISMATCH]'
            ));

            $results[] = [
                'sku' => $item['sku'],
                'name' => $item['name'],
                'before_vld' => $item['vld_stock'],
                'after_vld' => $vld_now,
                'before_exp' => $item['expected_ledger'],
                'after_exp' => $exp_now,
                'adjustment' => $item['auth_qty'],
                'lot_avail' => $lot_avail_now,
                'final_var' => $var_now
            ];
        }

        file_put_contents(
            'C:/Users/DFIT/.gemini/antigravity-ide/brain/0529f012-a44d-4c3c-bc3f-bcf8981c13f0/scratch/phase29_execution_results.json',
            json_encode($results, JSON_PRETTY_PRINT)
        );

        return 0;
    }
}
