<?php

namespace App\Services;

use App\Models\InventoryBalance;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\StockOpnameSession;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InventoryService
{
    /**
     * Reserve stock for an order during checkout.
     * Prevents overselling using row locking (lockForUpdate).
     */
    public function reserveStockForOrder(Order $order): bool
    {
        return DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                /** @var ProductVariant $variant */
                $variant = ProductVariant::lockForUpdate()->find($item->product_variant_id);

                if (!$variant) {
                    throw new \Exception("Varian produk dengan ID {$item->product_variant_id} tidak ditemukan.");
                }

                if ((int) $item->quantity < 1) {
                    throw new \Exception("Jumlah pesanan untuk SKU {$variant->sku} harus minimal 1 pcs.");
                }

                $available = $variant->physical_stock - $variant->reserved_stock;
                if ($available < $item->quantity) {
                    throw new \Exception("Stok tidak mencukupi untuk SKU {$variant->sku}. Tersedia: {$available}, diminta: {$item->quantity}.");
                }

                $stockBefore = $variant->physical_stock;
                $variant->increment('reserved_stock', $item->quantity);

                // Reserve in existing warehouse rack balances first so rack totals stay consistent
                $balances = InventoryBalance::lockForUpdate()
                    ->where('product_variant_id', $variant->id)
                    ->where('warehouse_id', $order->warehouse_id)
                    ->orderByRaw('(physical_stock - reserved_stock) DESC')
                    ->get();

                $primaryLocationId = null;
                $remainingToReserve = $item->quantity;

                if ($balances->isEmpty()) {
                    $otherWarehouseStock = (int) InventoryBalance::where('product_variant_id', $variant->id)
                        ->where('warehouse_id', '!=', $order->warehouse_id)
                        ->sum('physical_stock');
                    $localPhysicalStock = max(0, $stockBefore - $otherWarehouseStock);

                    $invBalance = InventoryBalance::create([
                        'product_variant_id' => $variant->id,
                        'warehouse_id' => $order->warehouse_id,
                        'warehouse_location_id' => null,
                        'physical_stock' => $localPhysicalStock,
                        'reserved_stock' => $item->quantity,
                    ]);
                    $primaryLocationId = $invBalance->warehouse_location_id;
                } else {
                    foreach ($balances as $bal) {
                        if ($remainingToReserve <= 0) {
                            break;
                        }
                        $balAvail = max(0, $bal->physical_stock - $bal->reserved_stock);
                        if ($balAvail <= 0) {
                            continue;
                        }
                        $take = min($balAvail, $remainingToReserve);
                        $bal->increment('reserved_stock', $take);
                        $remainingToReserve -= $take;
                        $primaryLocationId ??= $bal->warehouse_location_id;
                    }
                    // Fallback if aggregate variant stock exceeded rack records
                    if ($remainingToReserve > 0) {
                        $balances->first()->increment('reserved_stock', $remainingToReserve);
                        $primaryLocationId ??= $balances->first()->warehouse_location_id;
                    }
                }

                // Record reservation movement
                $this->recordStockMovement([
                    'type' => StockMovement::TYPE_RESERVATION,
                    'product_variant_id' => $variant->id,
                    'warehouse_id' => $order->warehouse_id,
                    'warehouse_location_id' => $primaryLocationId,
                    'quantity' => $item->quantity,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockBefore, // physical stock hasn't decreased yet
                    'cost_price_at_moment' => $variant->cost_price,
                    'reference_type' => 'Order',
                    'reference_id' => $order->id,
                    'user_id' => $order->user_id,
                    'notes' => "Reservasi stok checkout untuk Pesanan #{$order->order_number}",
                ]);
            }

            return true;
        });
    }

    /**
     * Release reserved stock when order is cancelled, expired, or failed.
     */
    public function releaseReservation(Order $order): bool
    {
        if ($order->is_reservation_released) {
            return true; // Already released
        }

        return DB::transaction(function () use ($order) {
            $lockedOrder = Order::lockForUpdate()->find($order->id);
            if (!$lockedOrder || $lockedOrder->is_reservation_released) {
                return true;
            }

            foreach ($lockedOrder->items as $item) {
                /** @var ProductVariant $variant */
                $variant = ProductVariant::lockForUpdate()->find($item->product_variant_id);
                if ($variant) {
                    $qtyToRelease = min($variant->reserved_stock, $item->quantity);
                    $variant->decrement('reserved_stock', $qtyToRelease);

                    $balances = InventoryBalance::lockForUpdate()
                        ->where('product_variant_id', $variant->id)
                        ->where('warehouse_id', $lockedOrder->warehouse_id)
                        ->where('reserved_stock', '>', 0)
                        ->get();

                    $remainingRelease = $item->quantity;
                    $primaryLocationId = $balances->first()?->warehouse_location_id;

                    foreach ($balances as $bal) {
                        if ($remainingRelease <= 0) {
                            break;
                        }
                        $invQty = min($bal->reserved_stock, $remainingRelease);
                        $bal->decrement('reserved_stock', $invQty);
                        $remainingRelease -= $invQty;
                    }

                    $this->recordStockMovement([
                        'type' => StockMovement::TYPE_RELEASE_RESERVATION,
                        'product_variant_id' => $variant->id,
                        'warehouse_id' => $lockedOrder->warehouse_id,
                        'warehouse_location_id' => $primaryLocationId,
                        'quantity' => -$qtyToRelease,
                        'stock_before' => $variant->physical_stock,
                        'stock_after' => $variant->physical_stock,
                        'cost_price_at_moment' => $variant->cost_price,
                        'reference_type' => 'Order',
                        'reference_id' => $lockedOrder->id,
                        'user_id' => $lockedOrder->user_id,
                        'notes' => "Pelepasan reservasi stok untuk Pesanan #{$lockedOrder->order_number} ({$lockedOrder->payment_status})",
                    ]);
                }
            }

            $lockedOrder->update(['is_reservation_released' => true]);
            return true;
        });
    }

    /**
     * Deduct stock upon verified successful payment (Idempotent).
     * Converts reservation to physical stock out exactly ONCE.
     */
    public function deductStockOnPaymentSuccess(Order $order): bool
    {
        // Strictly check idempotency flag
        if ($order->is_stock_deducted) {
            return true; // Already deducted, do NOT deduct again!
        }

        return DB::transaction(function () use ($order) {
            // Re-fetch order with lock to prevent race conditions
            $lockedOrder = Order::lockForUpdate()->find($order->id);
            if ($lockedOrder->is_stock_deducted) {
                return true;
            }

            foreach ($lockedOrder->items as $item) {
                /** @var ProductVariant $variant */
                $variant = ProductVariant::lockForUpdate()->find($item->product_variant_id);
                if (!$variant) {
                    continue;
                }

                $stockBefore = $variant->physical_stock;
                $deductQty = $item->quantity;

                // Release reservation and decrement physical stock
                $releaseReserved = min($variant->reserved_stock, $deductQty);
                $variant->decrement('reserved_stock', $releaseReserved);
                $variant->decrement('physical_stock', $deductQty);

                $stockAfter = $variant->physical_stock;

                // Update warehouse rack inventory balances (prioritize rows with active reservation)
                $balances = InventoryBalance::lockForUpdate()
                    ->where('product_variant_id', $variant->id)
                    ->where('warehouse_id', $lockedOrder->warehouse_id)
                    ->orderByDesc('reserved_stock')
                    ->orderByDesc('physical_stock')
                    ->get();

                $remainingDeduct = $deductQty;
                $primaryLocationId = $balances->first()?->warehouse_location_id;

                foreach ($balances as $bal) {
                    if ($remainingDeduct <= 0) {
                        break;
                    }
                    $balTake = min($bal->physical_stock, $remainingDeduct);
                    $balReservedRelease = min($bal->reserved_stock, $remainingDeduct);
                    if ($balReservedRelease > 0) {
                        $bal->decrement('reserved_stock', $balReservedRelease);
                    }
                    if ($balTake > 0) {
                        $bal->decrement('physical_stock', $balTake);
                        $remainingDeduct -= $balTake;
                    }
                }

                // Log official online_sale stock movement
                $this->recordStockMovement([
                    'type' => StockMovement::TYPE_ONLINE_SALE,
                    'product_variant_id' => $variant->id,
                    'warehouse_id' => $lockedOrder->warehouse_id,
                    'warehouse_location_id' => $primaryLocationId,
                    'quantity' => -$deductQty,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'cost_price_at_moment' => $variant->cost_price,
                    'reference_type' => 'Order',
                    'reference_id' => $lockedOrder->id,
                    'user_id' => $lockedOrder->user_id,
                    'notes' => "Pengurangan stok penjualan lunas untuk Pesanan #{$lockedOrder->order_number}",
                ]);
            }

            $lockedOrder->update([
                'is_stock_deducted' => true,
                'is_reservation_released' => true,
            ]);

            return true;
        });
    }

    /**
     * Restore previously deducted physical stock when a paid order is refunded or cancelled pre-shipment.
     */
    public function restoreDeductedStock(Order $order, ?User $actor = null, string $reason = ''): bool
    {
        if (!$order->is_stock_deducted) {
            return true;
        }

        return DB::transaction(function () use ($order, $actor, $reason) {
            $lockedOrder = Order::lockForUpdate()->find($order->id);
            if (!$lockedOrder || !$lockedOrder->is_stock_deducted) {
                return true;
            }

            foreach ($lockedOrder->items as $item) {
                /** @var ProductVariant|null $variant */
                $variant = ProductVariant::lockForUpdate()->find($item->product_variant_id);
                if (!$variant) {
                    continue;
                }

                $restoreQty = max(0, (int) $item->quantity);
                if ($restoreQty === 0) {
                    continue;
                }

                $stockBefore = $variant->physical_stock;
                $variant->increment('physical_stock', $restoreQty);
                $stockAfter = $variant->physical_stock;

                $saleMovement = StockMovement::where('reference_type', 'Order')
                    ->where('reference_id', $lockedOrder->id)
                    ->where('product_variant_id', $variant->id)
                    ->where('type', StockMovement::TYPE_ONLINE_SALE)
                    ->latest('id')
                    ->first();

                $locationId = $saleMovement?->warehouse_location_id;
                if ($locationId === null) {
                    $locationId = InventoryBalance::where('product_variant_id', $variant->id)
                        ->where('warehouse_id', $lockedOrder->warehouse_id)
                        ->orderByDesc('physical_stock')
                        ->value('warehouse_location_id');
                }

                $invBalance = InventoryBalance::lockForUpdate()->firstOrCreate(
                    [
                        'product_variant_id' => $variant->id,
                        'warehouse_id' => $lockedOrder->warehouse_id,
                        'warehouse_location_id' => $locationId,
                    ],
                    [
                        'physical_stock' => 0,
                        'reserved_stock' => 0,
                    ]
                );
                $invBalance->increment('physical_stock', $restoreQty);

                $this->recordStockMovement([
                    'type' => StockMovement::TYPE_STOCK_IN,
                    'product_variant_id' => $variant->id,
                    'warehouse_id' => $lockedOrder->warehouse_id,
                    'warehouse_location_id' => $locationId,
                    'quantity' => $restoreQty,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'cost_price_at_moment' => $variant->cost_price,
                    'reference_type' => 'Order',
                    'reference_id' => $lockedOrder->id,
                    'user_id' => $actor?->id ?? $lockedOrder->user_id,
                    'notes' => $reason !== '' ? $reason : "Pengembalian stok pembatalan Pesanan #{$lockedOrder->order_number}",
                ]);
            }

            $lockedOrder->update(['is_stock_deducted' => false]);

            return true;
        });
    }

    /**
     * Add stock in (Stok Masuk)
     */
    public function addStockIn(
        ProductVariant $variant,
        int $quantity,
        Warehouse $warehouse,
        ?WarehouseLocation $location = null,
        ?string $notes = null,
        ?User $user = null
    ): StockMovement {
        return DB::transaction(function () use ($variant, $quantity, $warehouse, $location, $notes, $user) {
            $lockedVariant = ProductVariant::lockForUpdate()->find($variant->id);
            $stockBefore = $lockedVariant->physical_stock;
            $lockedVariant->increment('physical_stock', $quantity);
            $stockAfter = $lockedVariant->physical_stock;

            $invBalance = InventoryBalance::lockForUpdate()->firstOrCreate(
                [
                    'product_variant_id' => $variant->id,
                    'warehouse_id' => $warehouse->id,
                    'warehouse_location_id' => $location?->id,
                ],
                [
                    'physical_stock' => 0,
                    'reserved_stock' => 0,
                ]
            );
            $invBalance->increment('physical_stock', $quantity);

            return $this->recordStockMovement([
                'type' => StockMovement::TYPE_STOCK_IN,
                'product_variant_id' => $variant->id,
                'warehouse_id' => $warehouse->id,
                'warehouse_location_id' => $location?->id,
                'quantity' => $quantity,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'cost_price_at_moment' => $variant->cost_price,
                'user_id' => $user?->id,
                'notes' => $notes ?? 'Penerimaan stok masuk',
            ]);
        });
    }

    /**
     * Record stock out (Stok Keluar Manual / Afkir / Rusak)
     */
    public function recordStockOut(
        ProductVariant $variant,
        int $quantity,
        Warehouse $warehouse,
        ?WarehouseLocation $location = null,
        ?string $notes = null,
        ?User $user = null
    ): StockMovement {
        return DB::transaction(function () use ($variant, $quantity, $warehouse, $location, $notes, $user) {
            $lockedVariant = ProductVariant::lockForUpdate()->find($variant->id);
            if ($lockedVariant->available_stock < $quantity) {
                throw new \Exception("Stok tersedia tidak mencukupi untuk SKU {$variant->sku}. Tersedia: {$lockedVariant->available_stock}");
            }

            $invBalance = InventoryBalance::lockForUpdate()
                ->where('product_variant_id', $variant->id)
                ->where('warehouse_id', $warehouse->id)
                ->where('warehouse_location_id', $location?->id)
                ->first();

            if ($location !== null) {
                $rackAvailable = $invBalance ? max(0, $invBalance->physical_stock - $invBalance->reserved_stock) : 0;
                if ($rackAvailable < $quantity) {
                    throw new \Exception("Stok pada rak {$location->code} tidak mencukupi untuk SKU {$variant->sku}. Tersedia di rak ini: {$rackAvailable} unit.");
                }
            }

            $stockBefore = $lockedVariant->physical_stock;
            $lockedVariant->decrement('physical_stock', $quantity);
            $stockAfter = $lockedVariant->physical_stock;

            if ($invBalance) {
                $invBalance->decrement('physical_stock', $quantity);
            }

            return $this->recordStockMovement([
                'type' => StockMovement::TYPE_STOCK_OUT,
                'product_variant_id' => $variant->id,
                'warehouse_id' => $warehouse->id,
                'warehouse_location_id' => $location?->id,
                'quantity' => -$quantity,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'cost_price_at_moment' => $variant->cost_price,
                'user_id' => $user?->id,
                'notes' => $notes ?? 'Pengeluaran stok barang',
            ]);
        });
    }

    /**
     * Adjust physical stock by relative delta inside row locks (safe under concurrency).
     */
    public function adjustStockByDelta(
        ProductVariant $variant,
        int $difference,
        Warehouse $warehouse,
        ?WarehouseLocation $location = null,
        string $reason = '',
        ?User $user = null,
        ?StockOpnameSession $session = null
    ): StockMovement {
        return DB::transaction(function () use ($variant, $difference, $warehouse, $location, $reason, $user, $session) {
            $lockedVariant = ProductVariant::lockForUpdate()->findOrFail($variant->id);
            $stockBefore = $lockedVariant->physical_stock;
            $newPhysicalStock = $stockBefore + $difference;

            if ($newPhysicalStock < 0) {
                throw new \Exception("Penyesuaian menyebabkan stok fisik negatif ({$newPhysicalStock}) untuk SKU {$lockedVariant->sku}.");
            }

            if ($newPhysicalStock < $lockedVariant->reserved_stock) {
                throw new \Exception("Stok fisik baru ({$newPhysicalStock}) tidak boleh lebih kecil dari stok yang sedang direservasi ({$lockedVariant->reserved_stock}) untuk SKU {$lockedVariant->sku}.");
            }

            $lockedVariant->physical_stock = $newPhysicalStock;
            $lockedVariant->save();

            $this->applyRackAdjustmentBalance($lockedVariant, $difference, $newPhysicalStock, $warehouse, $location);

            $type = $session ? StockMovement::TYPE_OPNAME_CORRECTION : StockMovement::TYPE_MANUAL_ADJUSTMENT;

            return $this->recordStockMovement([
                'type' => $type,
                'product_variant_id' => $lockedVariant->id,
                'warehouse_id' => $warehouse->id,
                'warehouse_location_id' => $location?->id,
                'quantity' => $difference,
                'stock_before' => $stockBefore,
                'stock_after' => $newPhysicalStock,
                'cost_price_at_moment' => $lockedVariant->cost_price,
                'reference_type' => $session ? 'StockOpnameSession' : 'ManualAdjustment',
                'reference_id' => $session?->id,
                'user_id' => $user?->id,
                'notes' => $reason,
            ]);
        });
    }

    /**
     * Adjust physical stock to a target value with audit trail
     */
    public function adjustStock(
        ProductVariant $variant,
        int $newPhysicalStock,
        Warehouse $warehouse,
        ?WarehouseLocation $location = null,
        string $reason = '',
        ?User $user = null,
        ?StockOpnameSession $session = null
    ): StockMovement {
        return DB::transaction(function () use ($variant, $newPhysicalStock, $warehouse, $location, $reason, $user, $session) {
            $lockedVariant = ProductVariant::lockForUpdate()->findOrFail($variant->id);
            $stockBefore = $lockedVariant->physical_stock;
            $difference = $newPhysicalStock - $stockBefore;

            // Ensure physical stock never drops below currently reserved stock
            if ($newPhysicalStock < $lockedVariant->reserved_stock) {
                throw new \Exception("Stok fisik baru ({$newPhysicalStock}) tidak boleh lebih kecil dari stok yang sedang direservasi ({$lockedVariant->reserved_stock}) untuk SKU {$lockedVariant->sku}.");
            }

            $lockedVariant->physical_stock = $newPhysicalStock;
            $lockedVariant->save();

            $this->applyRackAdjustmentBalance($lockedVariant, $difference, $newPhysicalStock, $warehouse, $location);

            $type = $session ? StockMovement::TYPE_OPNAME_CORRECTION : StockMovement::TYPE_MANUAL_ADJUSTMENT;

            return $this->recordStockMovement([
                'type' => $type,
                'product_variant_id' => $lockedVariant->id,
                'warehouse_id' => $warehouse->id,
                'warehouse_location_id' => $location?->id,
                'quantity' => $difference,
                'stock_before' => $stockBefore,
                'stock_after' => $newPhysicalStock,
                'cost_price_at_moment' => $lockedVariant->cost_price,
                'reference_type' => $session ? 'StockOpnameSession' : 'ManualAdjustment',
                'reference_id' => $session?->id,
                'user_id' => $user?->id,
                'notes' => $reason,
            ]);
        });
    }

    /**
     * Apply per-rack inventory balance delta safely without leaking global stock into empty racks.
     */
    protected function applyRackAdjustmentBalance(
        ProductVariant $lockedVariant,
        int $difference,
        int $newGlobalPhysicalStock,
        Warehouse $warehouse,
        ?WarehouseLocation $location
    ): void {
        $invBalance = InventoryBalance::lockForUpdate()
            ->where('product_variant_id', $lockedVariant->id)
            ->where('warehouse_id', $warehouse->id)
            ->where('warehouse_location_id', $location?->id)
            ->first();

        if ($invBalance) {
            $newRackStock = $invBalance->physical_stock + $difference;
            if ($newRackStock < $invBalance->reserved_stock) {
                throw new \Exception("Stok rak ({$newRackStock}) tidak boleh lebih kecil dari stok direservasi pada rak ini ({$invBalance->reserved_stock}) untuk SKU {$lockedVariant->sku}.");
            }
            $invBalance->physical_stock = max(0, $newRackStock);
            $invBalance->save();
            return;
        }

        $hasOtherBalances = InventoryBalance::where('product_variant_id', $lockedVariant->id)->exists();

        if (!$hasOtherBalances) {
            InventoryBalance::create([
                'product_variant_id' => $lockedVariant->id,
                'warehouse_id' => $warehouse->id,
                'warehouse_location_id' => $location?->id,
                'physical_stock' => max(0, $newGlobalPhysicalStock),
                'reserved_stock' => 0,
            ]);
            return;
        }

        if ($difference < 0) {
            throw new \Exception("Tidak dapat mengurangi stok dari rak yang belum memiliki saldo untuk SKU {$lockedVariant->sku}.");
        }

        InventoryBalance::create([
            'product_variant_id' => $lockedVariant->id,
            'warehouse_id' => $warehouse->id,
            'warehouse_location_id' => $location?->id,
            'physical_stock' => $difference,
            'reserved_stock' => 0,
        ]);
    }

    /**
     * Create a StockMovement record with unique sequential number
     */
    public function recordStockMovement(array $data): StockMovement
    {
        $movementNumber = 'SM-' . date('Ymd') . '-' . strtoupper(Str::random(6));

        return StockMovement::create(array_merge([
            'movement_number' => $movementNumber,
        ], $data));
    }
}
