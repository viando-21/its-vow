<?php

namespace App\Services;

use App\Models\ProductVariant;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockOpnameItem;
use App\Models\StockOpnameSession;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StockOpnameService
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    /**
     * Create a new Stock Opname session and initialize items snapshot
     */
    public function createSession(
        Warehouse $warehouse,
        string $title,
        string $sessionDate,
        ?string $notes,
        User $creator,
        ?array $variantIds = null,
        ?WarehouseLocation $location = null
    ): StockOpnameSession {
        return DB::transaction(function () use ($warehouse, $title, $sessionDate, $notes, $creator, $variantIds, $location) {
            $sessionNumber = 'SO-' . date('Ym') . '-' . strtoupper(Str::random(5));

            $session = StockOpnameSession::create([
                'session_number' => $sessionNumber,
                'warehouse_id' => $warehouse->id,
                'warehouse_location_id' => $location?->id,
                'session_date' => $sessionDate,
                'status' => StockOpnameSession::STATUS_DRAFT,
                'title' => $title,
                'notes' => $notes,
                'created_by' => $creator->id,
            ]);

            // Query active variants (with active non-trashed products) to snapshot
            $query = ProductVariant::with(['product', 'inventoryBalances' => function ($q) use ($warehouse, $location) {
                $q->where('warehouse_id', $warehouse->id);
                if ($location) {
                    $q->where('warehouse_location_id', $location->id);
                }
            }])
                ->where('is_active', true)
                ->whereHas('product', fn ($q) => $q->whereNull('deleted_at'));

            if (!empty($variantIds)) {
                $query->whereIn('id', $variantIds);
            } elseif ($location) {
                // Scope to variants currently stored on this rack (or include all active if rack is empty)
                $rackVariantIds = \App\Models\InventoryBalance::where('warehouse_id', $warehouse->id)
                    ->where('warehouse_location_id', $location->id)
                    ->pluck('product_variant_id');
                if ($rackVariantIds->isNotEmpty()) {
                    $query->whereIn('id', $rackVariantIds);
                }
            }

            $variants = $query->get();

            foreach ($variants as $variant) {
                $invBalance = $variant->inventoryBalances->first();
                if ($location) {
                    $systemStock = $invBalance ? $invBalance->physical_stock : 0;
                    $locationId = $location->id;
                } else {
                    $systemStock = $invBalance ? $invBalance->physical_stock : $variant->physical_stock;
                    $locationId = $invBalance?->warehouse_location_id;
                }
                $costPrice = $variant->cost_price;

                StockOpnameItem::create([
                    'stock_opname_session_id' => $session->id,
                    'product_variant_id' => $variant->id,
                    'warehouse_location_id' => $locationId,
                    'system_stock' => $systemStock,
                    'physical_count' => null,
                    'difference_units' => 0,
                    'cost_price' => $costPrice,
                    'difference_value' => 0.00,
                    'notes' => null,
                    'is_adjusted' => false,
                ]);
            }

            $session->recalculateSummary();
            return $session;
        });
    }

    /**
     * Save physical counts from worksheet
     * @param StockOpnameSession $session
     * @param array<int, array{physical_count: ?int, notes: ?string}> $itemsData [itemId => ['physical_count' => X, 'notes' => Y]]
     */
    public function saveCounts(StockOpnameSession $session, array $itemsData): void
    {
        DB::transaction(function () use ($session, $itemsData) {
            $lockedSession = StockOpnameSession::lockForUpdate()->findOrFail($session->id);
            if ($lockedSession->status === StockOpnameSession::STATUS_ADJUSTED) {
                throw new \Exception('Sesi ini sudah disesuaikan dan tidak dapat diubah lagi.');
            }

            foreach ($itemsData as $itemId => $data) {
                $item = StockOpnameItem::where('stock_opname_session_id', $lockedSession->id)
                    ->where('id', $itemId)
                    ->first();

                if ($item) {
                    $rawCount = isset($data['physical_count']) && $data['physical_count'] !== '' && $data['physical_count'] !== null
                        ? (int) $data['physical_count']
                        : null;

                    $item->setPhysicalCountAndCalculate($rawCount);
                    if (isset($data['notes'])) {
                        $item->notes = $data['notes'];
                    }
                    $item->save();
                }
            }

            if ($lockedSession->status === StockOpnameSession::STATUS_DRAFT) {
                $lockedSession->status = StockOpnameSession::STATUS_IN_PROGRESS;
            }

            $lockedSession->recalculateSummary();
        });
    }

    /**
     * Mark session count as completed
     */
    public function completeCount(StockOpnameSession $session, User $user): StockOpnameSession
    {
        return DB::transaction(function () use ($session, $user) {
            $lockedSession = StockOpnameSession::lockForUpdate()->findOrFail($session->id);
            if ($lockedSession->status === StockOpnameSession::STATUS_ADJUSTED) {
                throw new \Exception('Sesi ini sudah disesuaikan.');
            }

            $lockedSession->status = StockOpnameSession::STATUS_COMPLETED;
            $lockedSession->completed_by = $user->id;
            $lockedSession->completed_at = now();
            $lockedSession->recalculateSummary();
            $lockedSession->save();

            return $lockedSession;
        });
    }

    /**
     * Apply stock adjustments based on verified stock opname discrepancy
     * strictly idempotent and prevents double adjustments!
     */
    public function applyAdjustments(StockOpnameSession $session, string $reason, User $approver): StockAdjustment
    {
        return DB::transaction(function () use ($session, $reason, $approver) {
            $lockedSession = StockOpnameSession::lockForUpdate()->findOrFail($session->id);

            if ($lockedSession->status === StockOpnameSession::STATUS_ADJUSTED
                || StockAdjustment::where('stock_opname_session_id', $lockedSession->id)->exists()
            ) {
                throw new \Exception("Sesi Stock Opname #{$lockedSession->session_number} sudah pernah disesuaikan sebelumnya.");
            }

            $adjustmentNumber = 'ADJ-' . date('Ym') . '-' . strtoupper(Str::random(5));

            $adjustment = StockAdjustment::create([
                'adjustment_number' => $adjustmentNumber,
                'stock_opname_session_id' => $lockedSession->id,
                'warehouse_id' => $lockedSession->warehouse_id,
                'adjustment_date' => now()->toDateString(),
                'reason' => $reason,
                'approved_by' => $approver->id,
                'total_variance_units' => 0,
                'total_variance_value' => 0.00,
            ]);

            $totalVarianceUnits = 0;
            $totalVarianceValue = 0.00;

            $items = $lockedSession->items()
                ->where('is_adjusted', false)
                ->lockForUpdate()
                ->with(['productVariant', 'location'])
                ->get();

            foreach ($items as $item) {
                if ($item->physical_count === null) {
                    continue; // Skip uncounted items
                }

                $difference = $item->difference_units;
                if ($difference === 0) {
                    $item->is_adjusted = true;
                    $item->save();
                    continue; // No discrepancy to adjust
                }

                $variant = $item->productVariant;
                if (!$variant) {
                    continue;
                }

                // Adjust stock atomically by delta inside row lock to avoid stale overwrites
                $movement = $this->inventoryService->adjustStockByDelta(
                    variant: $variant,
                    difference: $difference,
                    warehouse: $lockedSession->warehouse,
                    location: $item->location,
                    reason: "Koreksi Stock Opname #{$lockedSession->session_number}: {$reason}",
                    user: $approver,
                    session: $lockedSession
                );

                $varianceValue = $difference * (float) $item->cost_price;
                $totalVarianceUnits += $difference;
                $totalVarianceValue += $varianceValue;

                StockAdjustmentItem::create([
                    'stock_adjustment_id' => $adjustment->id,
                    'product_variant_id' => $variant->id,
                    'warehouse_id' => $lockedSession->warehouse_id,
                    'warehouse_location_id' => $item->warehouse_location_id,
                    'stock_before' => $movement->stock_before,
                    'stock_after' => $movement->stock_after,
                    'difference' => $difference,
                    'cost_price' => $item->cost_price,
                    'variance_value' => $varianceValue,
                    'notes' => $item->notes,
                ]);

                $item->is_adjusted = true;
                $item->save();
            }

            $adjustment->update([
                'total_variance_units' => $totalVarianceUnits,
                'total_variance_value' => $totalVarianceValue,
            ]);

            $lockedSession->status = StockOpnameSession::STATUS_ADJUSTED;
            $lockedSession->adjusted_by = $approver->id;
            $lockedSession->adjusted_at = now();
            $lockedSession->recalculateSummary();
            $lockedSession->save();

            return $adjustment;
        });
    }
}
