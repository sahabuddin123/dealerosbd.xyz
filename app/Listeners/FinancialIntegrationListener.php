<?php

namespace App\Listeners;

use App\Events\CompanyDiscountCreated;
use App\Events\CompanyDiscountDeleted;
use App\Events\CompanyDiscountRestored;
use App\Events\CompanyDiscountUpdated;
use App\Events\DamageRecoverableCreated;
use App\Events\DamageRecoverableDeleted;
use App\Events\DamageRecoverableRestored;
use App\Events\DamageRecoverableUpdated;
use App\Events\PurchaseCreated;
use App\Events\PurchaseDeleted;
use App\Events\PurchaseRestored;
use App\Events\PurchaseUpdated;
use App\Events\SellCreated;
use App\Events\SellDeleted;
use App\Events\SellRestored;
use App\Events\SellUpdated;
use App\Services\FinancialIntegrationService;
use Illuminate\Support\Facades\DB;

class FinancialIntegrationListener
{
    protected FinancialIntegrationService $integrationService;

    public function __construct(FinancialIntegrationService $integrationService)
    {
        $this->integrationService = $integrationService;
    }

    public function handle($event)
    {
        if ($event instanceof PurchaseCreated || $event instanceof PurchaseUpdated || $event instanceof PurchaseRestored) {
            DB::afterCommit(function () use ($event) {
                try {
                    $this->integrationService->syncDamageRecoverable($event->transaction, ['reason' => 'purchase_sync']);
                } catch (\Throwable $e) {
                    \Log::error('Financial sync failed for purchase event', [
                        'event' => get_class($event),
                        'transaction_id' => $event->transaction->id ?? null,
                        'message' => $e->getMessage(),
                    ]);
                }
            });
            return;
        }

        if ($event instanceof PurchaseDeleted) {
            DB::afterCommit(function () use ($event) {
                try {
                    $this->integrationService->reverseDamageRecoverable($event->transaction, ['reason' => 'purchase_deleted']);
                } catch (\Throwable $e) {
                    \Log::error('Financial reverse sync failed for purchase delete event', [
                        'event' => get_class($event),
                        'transaction_id' => $event->transaction->id ?? null,
                        'message' => $e->getMessage(),
                    ]);
                }
            });
            return;
        }

        if ($event instanceof SellCreated || $event instanceof SellUpdated || $event instanceof SellRestored) {
            DB::afterCommit(function () use ($event) {
                try {
                    $this->integrationService->syncCompanyDiscount($event->transaction, ['reason' => 'company_discount_sync']);
                } catch (\Throwable $e) {
                    \Log::error('Financial sync failed for sell event', [
                        'event' => get_class($event),
                        'transaction_id' => $event->transaction->id ?? null,
                        'message' => $e->getMessage(),
                    ]);
                }
            });
            return;
        }

        if ($event instanceof SellDeleted) {
            DB::afterCommit(function () use ($event) {
                try {
                    $this->integrationService->reverseCompanyDiscount($event->transaction, ['reason' => 'company_discount_delete']);
                } catch (\Throwable $e) {
                    \Log::error('Financial reverse sync failed for sell delete event', [
                        'event' => get_class($event),
                        'transaction_id' => $event->transaction->id ?? null,
                        'message' => $e->getMessage(),
                    ]);
                }
            });
            return;
        }

        if ($event instanceof CompanyDiscountCreated || $event instanceof CompanyDiscountUpdated || $event instanceof CompanyDiscountRestored) {
            DB::afterCommit(function () use ($event) {
                try {
                    $this->integrationService->syncCompanyDiscount($event->transaction, ['reason' => 'company_discount_sync']);
                } catch (\Throwable $e) {
                    \Log::error('Financial sync failed for company discount event', [
                        'event' => get_class($event),
                        'transaction_id' => $event->transaction->id ?? null,
                        'message' => $e->getMessage(),
                    ]);
                }
            });
            return;
        }

        if ($event instanceof CompanyDiscountDeleted) {
            DB::afterCommit(function () use ($event) {
                try {
                    $this->integrationService->reverseCompanyDiscount($event->transaction, ['reason' => 'company_discount_delete']);
                } catch (\Throwable $e) {
                    \Log::error('Financial reverse sync failed for company discount delete event', [
                        'event' => get_class($event),
                        'transaction_id' => $event->transaction->id ?? null,
                        'message' => $e->getMessage(),
                    ]);
                }
            });
            return;
        }

        if ($event instanceof DamageRecoverableCreated || $event instanceof DamageRecoverableUpdated || $event instanceof DamageRecoverableRestored) {
            DB::afterCommit(function () use ($event) {
                try {
                    $this->integrationService->syncDamageRecoverable($event->transaction, ['reason' => 'damage_recoverable_sync']);
                } catch (\Throwable $e) {
                    \Log::error('Financial sync failed for damage recoverable event', [
                        'event' => get_class($event),
                        'transaction_id' => $event->transaction->id ?? null,
                        'message' => $e->getMessage(),
                    ]);
                }
            });
            return;
        }

        if ($event instanceof DamageRecoverableDeleted) {
            DB::afterCommit(function () use ($event) {
                try {
                    $this->integrationService->reverseDamageRecoverable($event->transaction, ['reason' => 'damage_recoverable_delete']);
                } catch (\Throwable $e) {
                    \Log::error('Financial reverse sync failed for damage recoverable delete event', [
                        'event' => get_class($event),
                        'transaction_id' => $event->transaction->id ?? null,
                        'message' => $e->getMessage(),
                    ]);
                }
            });
        }
    }
}
