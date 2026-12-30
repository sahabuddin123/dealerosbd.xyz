<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Product;
use App\Variation;
use App\VariationLocationDetails;
use App\PurchaseLine;
use App\TransactionSellLine;
use App\StockAdjustmentLine;
use App\BusinessLocation;
use Illuminate\Support\Facades\DB;

class ReconcileInventory extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventory:reconcile {--business_id= : Audit specific business ID} {--location_id= : Audit specific location ID} {--mismatches-only : Show only mismatches or manual reviews}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Read-only diagnostic command reconciling physical stock (VLD) against ledger equations and purchase lot availability';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('=================================================================================');
        $this->info('INVENTORY RECONCILIATION AUDIT — STRICTLY READ-ONLY DIAGNOSTIC (MUTATIONS: 0)');
        $this->info('=================================================================================');

        $business_id = $this->option('business_id');
        $location_id = $this->option('location_id');
        $mismatches_only = $this->option('mismatches-only');

        $query = BusinessLocation::query();
        if (!empty($business_id)) {
            $query->where('business_id', $business_id);
        } else {
            $query->whereIn('business_id', [2, 3]);
        }
        if (!empty($location_id)) {
            $query->where('id', $location_id);
        }
        $locations = $query->get();

        $headers = [
            'Product',
            'SKU',
            'Var ID',
            'Location',
            'VLD Stock',
            'Ledger Expected',
            'Stock Diff',
            'Lot Available',
            'Lot Diff',
            'Status'
        ];

        $table_rows = [];
        $total_audited = 0;
        $total_matches = 0;
        $total_mismatches = 0;
        $total_manual_reviews = 0;

        foreach ($locations as $loc) {
            $this->line("Auditing Location: {$loc->name} (Business ID: {$loc->business_id}, Location ID: {$loc->id})...");

            $variations = Variation::join('products as p', 'variations.product_id', '=', 'p.id')
                ->leftJoin('variation_location_details as vld', function($join) use ($loc) {
                    $join->on('variations.id', '=', 'vld.variation_id')
                         ->where('vld.location_id', '=', $loc->id);
                })
                ->where('p.business_id', $loc->business_id)
                ->where('p.enable_stock', 1)
                ->select(
                    'p.id as product_id',
                    'p.name as product_name',
                    'p.sku',
                    'variations.id as variation_id',
                    'vld.qty_available'
                )
                ->orderBy('p.id')
                ->get();

            foreach ($variations as $v) {
                $total_audited++;
                $var_id = $v->variation_id;

                // 1. Opening stock
                $opening = (float) PurchaseLine::join('transactions as t', 'purchase_lines.transaction_id', '=', 't.id')
                    ->where('purchase_lines.variation_id', $var_id)
                    ->where('t.location_id', $loc->id)
                    ->where('t.type', 'opening_stock')
                    ->sum('purchase_lines.quantity');

                // 2. Purchases
                $purchases = (float) PurchaseLine::join('transactions as t', 'purchase_lines.transaction_id', '=', 't.id')
                    ->where('purchase_lines.variation_id', $var_id)
                    ->where('t.location_id', $loc->id)
                    ->where('t.type', 'purchase')
                    ->where('t.status', 'received')
                    ->sum('purchase_lines.quantity');

                // 3. Purchase Returns
                $purchase_returns = (float) PurchaseLine::join('transactions as t', 'purchase_lines.transaction_id', '=', 't.id')
                    ->where('purchase_lines.variation_id', $var_id)
                    ->where('t.location_id', $loc->id)
                    ->where(function($q) {
                        $q->where('t.type', 'purchase_return')->orWhere('t.type', 'purchase');
                    })
                    ->sum('purchase_lines.quantity_returned');

                // 4. Transfers In
                $transfers_in = (float) PurchaseLine::join('transactions as t', 'purchase_lines.transaction_id', '=', 't.id')
                    ->where('purchase_lines.variation_id', $var_id)
                    ->where('t.location_id', $loc->id)
                    ->where('t.type', 'purchase_transfer')
                    ->where('t.status', 'received')
                    ->sum('purchase_lines.quantity');

                // 5. Transfers Out
                $transfers_out = (float) TransactionSellLine::join('transactions as t', 'transaction_sell_lines.transaction_id', '=', 't.id')
                    ->where('transaction_sell_lines.variation_id', $var_id)
                    ->where('t.location_id', $loc->id)
                    ->where('t.type', 'sell_transfer')
                    ->where('t.status', 'final')
                    ->sum('transaction_sell_lines.quantity');

                // 6. Gross Sold
                $sales_gross = (float) TransactionSellLine::join('transactions as t', 'transaction_sell_lines.transaction_id', '=', 't.id')
                    ->where('transaction_sell_lines.variation_id', $var_id)
                    ->where('t.location_id', $loc->id)
                    ->where('t.type', 'sell')
                    ->where('t.status', 'final')
                    ->sum('transaction_sell_lines.quantity');

                // 7. Sales Returns
                $sales_return = (float) TransactionSellLine::join('transactions as t', 'transaction_sell_lines.transaction_id', '=', 't.id')
                    ->where('transaction_sell_lines.variation_id', $var_id)
                    ->where('t.location_id', $loc->id)
                    ->where('t.type', 'sell')
                    ->where('t.status', 'final')
                    ->sum('transaction_sell_lines.quantity_returned');

                // 8. Adjustments
                $adjustments = (float) StockAdjustmentLine::join('transactions as t', 'stock_adjustment_lines.transaction_id', '=', 't.id')
                    ->where('stock_adjustment_lines.variation_id', $var_id)
                    ->where('t.location_id', $loc->id)
                    ->where('t.type', 'stock_adjustment')
                    ->sum('stock_adjustment_lines.quantity');

                $expected_stock = $opening + $purchases + $transfers_in + $sales_return 
                                - ($sales_gross + $purchase_returns + $transfers_out + $adjustments);

                $actual_vld = (float) ($v->qty_available ?? 0);
                $stock_diff = $actual_vld - $expected_stock;

                // Purchase lot available quantity calculation
                $pls = PurchaseLine::where('variation_id', $var_id)
                    ->join('transactions as t', 'purchase_lines.transaction_id', '=', 't.id')
                    ->where('t.location_id', $loc->id)
                    ->select('purchase_lines.*')
                    ->get();

                $total_lot_purchased = (float) $pls->sum('quantity');
                $total_lot_sold = (float) $pls->sum('quantity_sold');
                $total_lot_adjusted = (float) $pls->sum('quantity_adjusted');
                $total_lot_returned = (float) $pls->sum('quantity_returned');

                $lot_available = $total_lot_purchased - ($total_lot_sold + $total_lot_adjusted + $total_lot_returned);
                $lot_diff = $lot_available - $actual_vld;

                // Classification
                if ($v->sku === '0143') {
                    $status = 'MANUAL REVIEW';
                    $total_manual_reviews++;
                } elseif (abs($stock_diff) > 0.0001) {
                    $status = 'MISMATCH';
                    $total_mismatches++;
                } else {
                    $status = 'MATCH';
                    $total_matches++;
                }

                if (!$mismatches_only || $status !== 'MATCH') {
                    $table_rows[] = [
                        substr($v->product_name, 0, 24),
                        $v->sku,
                        $var_id,
                        substr($loc->name, 0, 16),
                        number_format($actual_vld, 2),
                        number_format($expected_stock, 2),
                        number_format($stock_diff, 2),
                        number_format($lot_available, 2),
                        number_format($lot_diff, 2),
                        $status
                    ];
                }
            }
        }

        $this->table($headers, array_slice($table_rows, 0, 100));
        if (count($table_rows) > 100) {
            $this->line("... and " . (count($table_rows) - 100) . " more rows.");
        }

        $this->info("\nAUDIT SUMMARY:");
        $this->info("Total Variations Audited: {$total_audited}");
        $this->info("Total Matches: {$total_matches}");
        $this->info("Total Mismatches: {$total_mismatches}");
        $this->info("Total Manual Reviews: {$total_manual_reviews}");
        $this->info("DATABASE MUTATIONS: 0 (Strictly Read-Only)");

        return 0;
    }
}
