<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Transaction;
use App\DealershipClaim;
use App\DealershipClaimLine;

class ReconcileHistoricalCompanySubsidies extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reconcile:historical-company-subsidies {--execute : Perform the actual database reconciliation} {--business_id=3 : Business ID to reconcile}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reclassify historical Company Discounts & Products Damage amounts from Customer/DSR Due to Company Subsidies & Receivables';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $is_execute = $this->option('execute');
        $business_id = intval($this->option('business_id') ?: 3);

        $this->info("========================================================================================");
        $this->info($is_execute ? "EXECUTION MODE: Reclassifying Historical Company Subsidies" : "DRY-RUN MODE: Auditing Historical Company Subsidies (No Database Changes)");
        $this->info("Business ID: {$business_id}");
        $this->info("========================================================================================\n");

        $all_txns = DB::table('transactions as t')
            ->leftJoin('contacts as c', 't.contact_id', '=', 'c.id')
            ->leftJoin('users as u', 't.commission_agent', '=', 'u.id')
            ->where('t.business_id', $business_id)
            ->where('t.type', 'sell')
            ->where('t.status', 'final')
            ->where(function ($q) {
                $q->where('t.company_discount_amount', '>', 0)
                  ->orWhere('t.products_damage_amount', '>', 0);
            })
            ->select([
                't.id', 't.invoice_no', 't.transaction_date', 't.contact_id', 'c.name as customer_name',
                't.commission_agent', 'u.first_name as dsr_first_name', 'u.last_name as dsr_last_name',
                't.total_before_tax', 't.discount_amount', 't.discount_type',
                't.company_discount_amount', 't.products_damage_amount', 't.final_total', 't.payment_status',
                't.created_by'
            ])
            ->orderBy('t.id', 'asc')
            ->get();

        $affected = [];
        $skipped_no_false_due = 0;
        $total_co_disc_reclassified = 0;
        $total_damage_reclassified = 0;
        $total_reclassified = 0;
        $customer_due_before = 0;
        $customer_due_after = 0;

        foreach ($all_txns as $t) {
            $final_total = floatval($t->final_total);
            $co_disc = floatval($t->company_discount_amount);
            $damage = floatval($t->products_damage_amount);
            $co_subsidy = $co_disc + $damage;

            $paid = floatval(DB::table('transaction_payments')->where('transaction_id', $t->id)->sum('amount'));
            $actual_customer_due = max(0, $final_total - $paid);
            $correct_customer_payable = max(0, $final_total - $co_subsidy);
            $correct_customer_due = max(0, $correct_customer_payable - $paid);

            $false_due = max(0, $actual_customer_due - $correct_customer_due);
            $reclassification_amount = min($false_due, $co_subsidy);

            $customer_due_before += $actual_customer_due;
            $customer_due_after += $correct_customer_due;

            if ($reclassification_amount > 0) {
                // Find company mapping from sell lines
                $lines = DB::table('transaction_sell_lines as tsl')
                    ->join('products as p', 'tsl.product_id', '=', 'p.id')
                    ->leftJoin('brands as b', 'p.brand_id', '=', 'b.id')
                    ->leftJoin('dealership_companies as comp', 'b.company_id', '=', 'comp.id')
                    ->where('tsl.transaction_id', $t->id)
                    ->select(
                        'comp.id as company_id',
                        'comp.name as company_name',
                        'tsl.quantity',
                        'tsl.unit_price',
                        'tsl.product_id',
                        'tsl.variation_id',
                        DB::raw('(tsl.quantity * tsl.unit_price) as line_val')
                    )
                    ->get();

                $company_names = $lines->pluck('company_name')->filter()->unique()->values()->toArray();
                $company_str = !empty($company_names) ? implode(', ', $company_names) : 'Unassigned';

                $disc_part = min($reclassification_amount, $co_disc);
                $dmg_part = min(max(0, $reclassification_amount - $co_disc), $damage);
                if ($damage > 0 && $co_disc == 0) {
                    $dmg_part = min($reclassification_amount, $damage);
                }

                $total_co_disc_reclassified += $disc_part;
                $total_damage_reclassified += $dmg_part;
                $total_reclassified += $reclassification_amount;

                $dsr_name = trim(($t->dsr_first_name ?? '') . ' ' . ($t->dsr_last_name ?? ''));
                if (empty($dsr_name)) $dsr_name = $t->customer_name;

                $affected[] = [
                    'id' => $t->id,
                    'invoice_no' => $t->invoice_no,
                    'customer' => $t->customer_name,
                    'dsr' => $dsr_name,
                    'final_total' => $final_total,
                    'paid' => $paid,
                    'co_disc' => $co_disc,
                    'damage' => $damage,
                    'actual_due' => $actual_customer_due,
                    'correct_payable' => $correct_customer_payable,
                    'correct_due' => $correct_customer_due,
                    'false_due' => $false_due,
                    'reclassify' => $reclassification_amount,
                    'company_str' => $company_str,
                    'lines' => $lines,
                    'created_by' => $t->created_by,
                    'contact_id' => $t->contact_id,
                    'dsr_user_id' => $t->commission_agent,
                    'transaction_date' => $t->transaction_date
                ];
            } else {
                $skipped_no_false_due++;
            }
        }

        // Output Table
        $table_data = [];
        foreach ($affected as $r) {
            $table_data[] = [
                $r['invoice_no'],
                $r['id'],
                substr($r['customer'], 0, 14),
                number_format($r['final_total'], 2),
                number_format($r['paid'], 2),
                number_format($r['co_disc'], 2),
                number_format($r['damage'], 2),
                number_format($r['actual_due'], 2),
                number_format($r['reclassify'], 2),
                number_format($r['correct_due'], 2),
                substr($r['company_str'], 0, 16)
            ];
        }

        $this->table([
            'Inv No', 'ID', 'Customer / DSR', 'Final Total', 'Paid', 'Co Disc', 'Damage', 'Current Due', 'Reclassify', 'Genuine Due', 'Company'
        ], $table_data);

        $this->info("\n========================================================================================");
        $this->info("RECONCILIATION SUMMARY");
        $this->info("========================================================================================");
        $this->line("Total Scanned Invoices with Subsidies: <comment>{$all_txns->count()}</comment>");
        $this->line("Total Invoices Skipped (No False Due): <comment>{$skipped_no_false_due}</comment>");
        $this->line("Total Affected Invoices to Reclassify: <comment>" . count($affected) . "</comment>");
        $this->line("Total Company Discounts Reclassified:  <info>৳ " . number_format($total_co_disc_reclassified, 2) . "</info>");
        $this->line("Total Products Damage Reclassified:    <info>৳ " . number_format($total_damage_reclassified, 2) . "</info>");
        $this->line("----------------------------------------------------------------------------------------");
        $this->line("TOTAL TO MOVE TO COMPANY SUBSIDIES:    <info>৳ " . number_format($total_reclassified, 2) . "</info>");
        $this->line("Customer Due Before Reconciliation:    <error>৳ " . number_format($customer_due_before, 2) . "</error>");
        $this->line("Customer Due After Reconciliation:     <info>৳ " . number_format($customer_due_after, 2) . "</info>");
        $this->line("Net Customer Due Reduction:            <info>৳ " . number_format($customer_due_before - $customer_due_after, 2) . "</info>");
        $this->info("========================================================================================\n");

        if (!$is_execute) {
            $this->warn("[DRY-RUN COMPLETE] No database changes were made. Run with --execute to perform reconciliation.");
            return 0;
        }

        // ==================== EXECUTE MODE ====================
        $this->info("Beginning Database Transaction Execution...");
        DB::beginTransaction();

        try {
            $claims_created = 0;

            foreach ($affected as $item) {
                $txn_id = $item['id'];
                $lines = $item['lines'];
                $total_lines_val = $lines->sum('line_val') ?: 1;

                // Group lines by company_id for accurate multi-company allocation
                $lines_by_company = $lines->groupBy('company_id');

                foreach ($lines_by_company as $company_id => $company_lines) {
                    if (empty($company_id)) continue;

                    $comp_val = $company_lines->sum('line_val');
                    $comp_ratio = $comp_val / $total_lines_val;

                    // 1. Company Discount Claim per Company
                    if ($item['co_disc'] > 0) {
                        $comp_co_disc = round($item['co_disc'] * $comp_ratio, 2);
                        if ($comp_co_disc > 0) {
                            $claim_no = 'CLM-CO-DISC-' . str_pad($item['invoice_no'], 6, '0', STR_PAD_LEFT) . ($lines_by_company->count() > 1 ? "-{$company_id}" : '');
                            $claim = DealershipClaim::firstOrNew([
                                'business_id' => $business_id,
                                'transaction_id' => $txn_id,
                                'company_id' => $company_id,
                                'claim_type' => 'company_discount'
                            ]);

                            $claim->claim_no = $claim_no;
                            $claim->contact_id = $item['contact_id'];
                            $claim->dsr_user_id = $item['dsr_user_id'];
                            $claim->total_claim_amount = $comp_co_disc;
                            $claim->status = 'pending';
                            $claim->claim_date = $item['transaction_date'];
                            $claim->notes = 'Historical Company Discount reclassified from Invoice #' . $item['invoice_no'];
                            $claim->created_by = $item['created_by'];
                            $claim->save();

                            // Sync Claim Lines
                            DB::table('dealership_claim_lines')->where('claim_id', $claim->id)->delete();
                            foreach ($company_lines as $cline) {
                                DealershipClaimLine::create([
                                    'claim_id' => $claim->id,
                                    'product_id' => $cline->product_id,
                                    'variation_id' => $cline->variation_id,
                                    'quantity' => $cline->quantity,
                                    'unit_price' => $cline->unit_price,
                                    'total_amount' => $comp_co_disc,
                                    'reason' => 'Company Trade Discount'
                                ]);
                            }
                            $claims_created++;
                        }
                    }

                    // 2. Damage Claim per Company
                    if ($item['damage'] > 0) {
                        $comp_damage = round($item['damage'] * $comp_ratio, 2);
                        if ($comp_damage > 0) {
                            $claim_no = 'CLM-DMG-' . str_pad($item['invoice_no'], 6, '0', STR_PAD_LEFT) . ($lines_by_company->count() > 1 ? "-{$company_id}" : '');
                            $claim = DealershipClaim::firstOrNew([
                                'business_id' => $business_id,
                                'transaction_id' => $txn_id,
                                'company_id' => $company_id,
                                'claim_type' => 'damage'
                            ]);

                            $claim->claim_no = $claim_no;
                            $claim->contact_id = $item['contact_id'];
                            $claim->dsr_user_id = $item['dsr_user_id'];
                            $claim->total_claim_amount = $comp_damage;
                            $claim->status = 'pending';
                            $claim->claim_date = $item['transaction_date'];
                            $claim->notes = 'Historical Products Damage Claim reclassified from Invoice #' . $item['invoice_no'];
                            $claim->created_by = $item['created_by'];
                            $claim->save();

                            // Sync Claim Lines
                            DB::table('dealership_claim_lines')->where('claim_id', $claim->id)->delete();
                            foreach ($company_lines as $cline) {
                                DealershipClaimLine::create([
                                    'claim_id' => $claim->id,
                                    'product_id' => $cline->product_id,
                                    'variation_id' => $cline->variation_id,
                                    'quantity' => $cline->quantity,
                                    'unit_price' => $cline->unit_price,
                                    'total_amount' => $comp_damage,
                                    'reason' => 'Damaged Product Claim'
                                ]);
                            }
                            $claims_created++;
                        }
                    }
                }

                // 3. Update Transaction payment_status if genuine due is 0
                $new_payment_status = $item['correct_due'] <= 0 ? 'paid' : ($item['paid'] > 0 ? 'partial' : 'due');
                DB::table('transactions')
                    ->where('id', $txn_id)
                    ->update(['payment_status' => $new_payment_status]);
            }

            DB::commit();
            $this->info("[SUCCESS] Historical Company Subsidies successfully reclassified and persisted in database!");
            $this->info("Total Claims Created / Synced: {$claims_created}");
            return 0;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("[ERROR] Reconciliation failed! All changes rolled back: " . $e->getMessage());
            return 1;
        }
    }
}
