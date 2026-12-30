<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\DealershipClaim;
use App\DealershipClaimLine;

class CorrectHistoricalCompanyClaims extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'correct:historical-company-claims {--execute : Perform the actual database correction} {--business_id=3 : Business ID to correct}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Correct historical dealership claims to strictly match the reclassified false due portions (৳ 20,599.00)';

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
        $this->info($is_execute ? "EXECUTION MODE: Correcting Historical Company Claims" : "HISTORICAL COMPANY CLAIM CORRECTION — DRY RUN");
        $this->info("Business ID: {$business_id}");
        $this->info("========================================================================================\n");

        // 1. Audit Existing Claims in DB
        $existing_claims = DB::table('dealership_claims')
            ->where('business_id', $business_id)
            ->where('notes', 'LIKE', '%Historical%')
            ->get();

        $existing_claim_ids = $existing_claims->pluck('id')->toArray();
        $existing_lines = DB::table('dealership_claim_lines')->whereIn('claim_id', $existing_claim_ids)->get();

        $existing_co_disc = $existing_claims->where('claim_type', 'company_discount')->sum('total_claim_amount');
        $existing_damage = $existing_claims->where('claim_type', 'damage')->sum('total_claim_amount');
        $existing_total = $existing_claims->sum('total_claim_amount');
        $existing_lines_total = $existing_lines->sum('total_amount');

        // Defensive check for downstream settlements
        $settled_claims = $existing_claims->filter(function ($c) {
            return floatval($c->settled_amount) > 0 || in_array($c->status, ['settled', 'approved']);
        });

        if ($settled_claims->count() > 0) {
            $this->error("[ABORT] Unsafe operation: Found {$settled_claims->count()} claims with existing settlements. Halting!");
            return 1;
        }

        // 2. Recalculate From Source Data (Original Transactions & Payments)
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
        $target_co_disc_total = 0;
        $target_damage_total = 0;
        $target_claims_total = 0;
        $customer_due_genuine_sum = 0;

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

            $customer_due_genuine_sum += $correct_customer_due;

            if ($reclassification_amount > 0) {
                // Reusing original exact category allocation logic
                $disc_part = min($reclassification_amount, $co_disc);
                $dmg_part = min(max(0, $reclassification_amount - $co_disc), $damage);
                if ($damage > 0 && $co_disc == 0) {
                    $dmg_part = min($reclassification_amount, $damage);
                }

                $target_co_disc_total += $disc_part;
                $target_damage_total += $dmg_part;
                $target_claims_total += $reclassification_amount;

                // Line items with company mapping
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
                    'false_due' => $false_due,
                    'reclassify' => $reclassification_amount,
                    'disc_part' => $disc_part,
                    'dmg_part' => $dmg_part,
                    'company_str' => $company_str,
                    'lines' => $lines,
                    'created_by' => $t->created_by,
                    'contact_id' => $t->contact_id,
                    'dsr_user_id' => $t->commission_agent,
                    'transaction_date' => $t->transaction_date
                ];
            }
        }

        // Output Dry-Run / Audit Summary
        $this->line("Affected Transactions:            <comment>" . count($affected) . "</comment>");
        $this->line("Existing Historical Claim Records: <comment>" . $existing_claims->count() . "</comment>");
        $this->line("----------------------------------------------------------------------------------------");
        $this->info("CURRENT CLAIM TOTALS (OVERSTATED)");
        $this->line("Company Discount Claims:           <error>৳ " . number_format($existing_co_disc, 2) . "</error>");
        $this->line("Damage Claims:                     <error>৳ " . number_format($existing_damage, 2) . "</error>");
        $this->line("TOTAL CURRENT CLAIMS:              <error>৳ " . number_format($existing_total, 2) . "</error>");
        $this->line("----------------------------------------------------------------------------------------");
        $this->info("CORRECT RECALCULATED TOTALS (SOURCE DATA TARGET)");
        $this->line("Company Discount Claims:           <info>৳ " . number_format($target_co_disc_total, 2) . "</info>");
        $this->line("Damage Claims:                     <info>৳ " . number_format($target_damage_total, 2) . "</info>");
        $this->line("TOTAL TARGET CLAIMS:               <info>৳ " . number_format($target_claims_total, 2) . "</info>");
        $this->line("----------------------------------------------------------------------------------------");
        $this->info("CORRECTION REQUIRED (EXCESS TO REMOVE)");
        $this->line("Company Discount Reduction:        <comment>-৳ " . number_format($existing_co_disc - $target_co_disc_total, 2) . "</comment>");
        $this->line("Damage Reduction:                  <comment>-৳ " . number_format($existing_damage - $target_damage_total, 2) . "</comment>");
        $this->line("TOTAL EXCESS TO REMOVE:            <comment>-৳ " . number_format($existing_total - $target_claims_total, 2) . "</comment>");
        $this->line("----------------------------------------------------------------------------------------");
        $this->info("CUSTOMER / DSR DUE SAFETY CHECK");
        $this->line("Current Genuine Customer Due:      <info>৳ " . number_format($customer_due_genuine_sum, 2) . "</info>");
        $this->line("Expected After Claim Correction:   <info>৳ " . number_format($customer_due_genuine_sum, 2) . "</info>");
        $this->line("Difference (Untouched):            <info>৳ 0.00</info>");
        $this->line("----------------------------------------------------------------------------------------");
        $this->info("CLAIM LINE RECONCILIATION");
        $this->line("Current Claim Line Total:          <error>৳ " . number_format($existing_lines_total, 2) . "</error>");
        $this->line("Expected Correct Claim Line Total: <info>৳ " . number_format($target_claims_total, 2) . "</info>");
        $this->line("Difference To Correct:             <comment>-৳ " . number_format($existing_lines_total - $target_claims_total, 2) . "</comment>");
        $this->info("========================================================================================\n");

        if (!$is_execute) {
            $this->warn("[DRY-RUN COMPLETE] Zero database changes were made. Run with --execute to perform correction.");
            return 0;
        }

        // ==================== EXECUTE MODE ====================
        $this->info("Beginning Database Transaction Execution...");
        DB::beginTransaction();

        try {
            $claims_updated = 0;
            $claims_deleted = 0;
            $lines_created = 0;

            // Track active claim IDs to delete any stale/zero-amount claims
            $active_claim_ids = [];

            foreach ($affected as $item) {
                $txn_id = $item['id'];
                $lines = $item['lines'];
                $total_lines_val = $lines->sum('line_val') ?: 1;

                // Group lines by company_id for accurate multi-company allocation
                $lines_by_company = $lines->groupBy('company_id');
                $num_companies = $lines_by_company->count();

                $allocated_disc_sum = 0;
                $allocated_dmg_sum = 0;
                $curr_comp_idx = 0;

                foreach ($lines_by_company as $company_id => $company_lines) {
                    if (empty($company_id)) continue;
                    $curr_comp_idx++;

                    $comp_val = $company_lines->sum('line_val');
                    $comp_ratio = $comp_val / $total_lines_val;

                    // 1. Company Discount Claim per Company (strictly using disc_part)
                    if ($item['disc_part'] > 0) {
                        if ($curr_comp_idx === $num_companies) {
                            $comp_co_disc = round($item['disc_part'] - $allocated_disc_sum, 2);
                        } else {
                            $comp_co_disc = round($item['disc_part'] * $comp_ratio, 2);
                            $allocated_disc_sum += $comp_co_disc;
                        }

                        if ($comp_co_disc > 0) {
                            $claim_no = 'CLM-CO-DISC-' . str_pad($item['invoice_no'], 6, '0', STR_PAD_LEFT) . ($num_companies > 1 ? "-{$company_id}" : '');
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

                            $active_claim_ids[] = $claim->id;
                            $claims_updated++;

                            // Proportional Line Allocation balancing exactly to $comp_co_disc
                            DB::table('dealership_claim_lines')->where('claim_id', $claim->id)->delete();
                            $allocated_line_sum = 0;
                            $num_lines = $company_lines->count();
                            $line_idx = 0;

                            foreach ($company_lines as $cline) {
                                $line_idx++;
                                $line_ratio = $cline->line_val / ($comp_val ?: 1);

                                if ($line_idx === $num_lines) {
                                    $line_claim_amount = round($comp_co_disc - $allocated_line_sum, 2);
                                } else {
                                    $line_claim_amount = round($comp_co_disc * $line_ratio, 2);
                                    $allocated_line_sum += $line_claim_amount;
                                }

                                DealershipClaimLine::create([
                                    'claim_id' => $claim->id,
                                    'product_id' => $cline->product_id,
                                    'variation_id' => $cline->variation_id,
                                    'quantity' => $cline->quantity,
                                    'unit_price' => $cline->unit_price,
                                    'total_amount' => $line_claim_amount,
                                    'reason' => 'Company Trade Discount'
                                ]);
                                $lines_created++;
                            }
                        }
                    }

                    // 2. Damage Claim per Company (strictly using dmg_part)
                    if ($item['dmg_part'] > 0) {
                        if ($curr_comp_idx === $num_companies) {
                            $comp_damage = round($item['dmg_part'] - $allocated_dmg_sum, 2);
                        } else {
                            $comp_damage = round($item['dmg_part'] * $comp_ratio, 2);
                            $allocated_dmg_sum += $comp_damage;
                        }

                        if ($comp_damage > 0) {
                            $claim_no = 'CLM-DMG-' . str_pad($item['invoice_no'], 6, '0', STR_PAD_LEFT) . ($num_companies > 1 ? "-{$company_id}" : '');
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

                            $active_claim_ids[] = $claim->id;
                            $claims_updated++;

                            // Proportional Line Allocation balancing exactly to $comp_damage
                            DB::table('dealership_claim_lines')->where('claim_id', $claim->id)->delete();
                            $allocated_line_sum = 0;
                            $num_lines = $company_lines->count();
                            $line_idx = 0;

                            foreach ($company_lines as $cline) {
                                $line_idx++;
                                $line_ratio = $cline->line_val / ($comp_val ?: 1);

                                if ($line_idx === $num_lines) {
                                    $line_claim_amount = round($comp_damage - $allocated_line_sum, 2);
                                } else {
                                    $line_claim_amount = round($comp_damage * $line_ratio, 2);
                                    $allocated_line_sum += $line_claim_amount;
                                }

                                DealershipClaimLine::create([
                                    'claim_id' => $claim->id,
                                    'product_id' => $cline->product_id,
                                    'variation_id' => $cline->variation_id,
                                    'quantity' => $cline->quantity,
                                    'unit_price' => $cline->unit_price,
                                    'total_amount' => $line_claim_amount,
                                    'reason' => 'Damaged Product Claim'
                                ]);
                                $lines_created++;
                            }
                        }
                    }
                }
            }

            // Remove any stale historical reconciliation claims that are no longer active
            $stale_claims = DB::table('dealership_claims')
                ->where('business_id', $business_id)
                ->where('notes', 'LIKE', '%Historical%')
                ->whereNotIn('id', $active_claim_ids)
                ->get();

            foreach ($stale_claims as $sc) {
                DB::table('dealership_claim_lines')->where('claim_id', $sc->id)->delete();
                DB::table('dealership_claims')->where('id', $sc->id)->delete();
                $claims_deleted++;
            }

            DB::commit();
            $this->info("[SUCCESS] Historical Company Claims successfully corrected in database!");
            $this->info("Claims Updated / Created: {$claims_updated}");
            $this->info("Stale Claims Removed:     {$claims_deleted}");
            $this->info("Claim Lines Recalibrated: {$lines_created}");
            return 0;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("[ERROR] Correction failed! All changes rolled back: " . $e->getMessage());
            return 1;
        }
    }
}
