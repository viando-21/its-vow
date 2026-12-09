<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryBalance;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\StockOpnameItem;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProductVariantController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    public function index(Request $request)
    {
        $query = ProductVariant::with(['product.category', 'inventoryBalances.warehouse']);

        if ($search = $request->input('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('sku', 'like', "%{$search}%")
                  ->orWhere('size', 'like', "%{$search}%")
                  ->orWhere('color', 'like', "%{$search}%")
                  ->orWhereHas('product', function ($p) use ($search) {
                      $p->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($filter = $request->input('stock_status')) {
            if ($filter === 'low') {
                $query->whereRaw('physical_stock <= min_stock_threshold');
            } elseif ($filter === 'out') {
                $query->whereRaw('(physical_stock - reserved_stock) <= 0');
            }
        }

        $variants = $query->paginate(20)->withQueryString();

        return view('admin.variants.index', compact('variants'));
    }

    public function store(Request $request, Product $product)
    {
        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:80', 'unique:product_variants,sku'],
            'size' => ['required', 'string', 'max:50'],
            'color' => ['required', 'string', 'max:50'],
            'color_code' => ['nullable', 'string', 'max:10'],
            'additional_price' => ['nullable', 'integer', 'min:0'],
            'min_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'initial_stock' => ['nullable', 'integer', 'min:0'],
            'physical_stock' => ['nullable', 'integer', 'min:0'],
            'warehouse_location_id' => ['nullable', 'integer', 'exists:warehouse_locations,id'],
        ]);

        $defaultWarehouse = Warehouse::where('is_active', true)->first();

        DB::transaction(function () use ($validated, $request, $product, $defaultWarehouse) {
            $initialStock = (int) ($validated['initial_stock'] ?? $validated['physical_stock'] ?? $request->input('physical_stock', 0));

            $variant = ProductVariant::create([
                'product_id' => $product->id,
                'sku' => strtoupper($validated['sku']),
                'size' => $validated['size'],
                'color' => $validated['color'],
                'color_code' => $validated['color_code'] ?? '#CCCCCC',
                'additional_price' => $validated['additional_price'] ?? 0,
                'physical_stock' => $initialStock,
                'reserved_stock' => 0,
                'min_stock_threshold' => $validated['min_stock_threshold'] ?? 5,
                'is_active' => true,
            ]);

            if ($defaultWarehouse && $initialStock > 0) {
                $locationId = $validated['warehouse_location_id'] ?? null;
                $location = $locationId
                    ? WarehouseLocation::where('warehouse_id', $defaultWarehouse->id)
                        ->where('is_active', true)
                        ->find($locationId)
                    : null;

                if (!$location) {
                    $location = WarehouseLocation::where('warehouse_id', $defaultWarehouse->id)
                        ->where('is_active', true)
                        ->orderBy('id')
                        ->first();
                }

                if (!$location) {
                    $location = WarehouseLocation::firstOrCreate(
                        ['warehouse_id' => $defaultWarehouse->id, 'code' => 'RAK-01'],
                        ['name' => 'Rak Utama Toko', 'is_active' => true]
                    );
                }

                InventoryBalance::create([
                    'product_variant_id' => $variant->id,
                    'warehouse_id' => $defaultWarehouse->id,
                    'warehouse_location_id' => $location->id,
                    'physical_stock' => $initialStock,
                    'reserved_stock' => 0,
                ]);

                $this->inventoryService->recordStockMovement([
                    'type' => StockMovement::TYPE_INITIAL,
                    'product_variant_id' => $variant->id,
                    'warehouse_id' => $defaultWarehouse->id,
                    'warehouse_location_id' => $location->id,
                    'quantity' => $initialStock,
                    'stock_before' => 0,
                    'stock_after' => $initialStock,
                    'cost_price_at_moment' => $product->cost_price,
                    'user_id' => Auth::id(),
                    'notes' => "Stok awal varian baru {$variant->sku}",
                ]);
            }
        });

        return back()->with('success', "Varian SKU {$validated['sku']} berhasil ditambahkan.");
    }

    public function update(Request $request, ProductVariant $variant)
    {
        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:80', 'unique:product_variants,sku,' . $variant->id],
            'size' => ['required', 'string', 'max:50'],
            'color' => ['required', 'string', 'max:50'],
            'color_code' => ['nullable', 'string', 'max:10'],
            'additional_price' => ['nullable', 'integer', 'min:0'],
            'min_stock_threshold' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $variant->update([
            'sku' => strtoupper($validated['sku']),
            'size' => $validated['size'],
            'color' => $validated['color'],
            'color_code' => $validated['color_code'] ?? $variant->color_code,
            'additional_price' => $validated['additional_price'] ?? 0,
            'min_stock_threshold' => $validated['min_stock_threshold'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Varian SKU {$variant->sku} berhasil diperbarui.");
    }

    public function destroy(ProductVariant $variant)
    {
        $deletedSku = DB::transaction(function () use ($variant) {
            $lockedVariant = ProductVariant::where('id', $variant->id)->lockForUpdate()->first();
            if (!$lockedVariant) {
                return null;
            }

            $hasHistory = $lockedVariant->stockMovements()->exists()
                || $lockedVariant->orderItems()->exists()
                || StockOpnameItem::where('product_variant_id', $lockedVariant->id)->exists()
                || InventoryBalance::where('product_variant_id', $lockedVariant->id)
                    ->where(fn ($q) => $q->where('physical_stock', '>', 0)->orWhere('reserved_stock', '>', 0))
                    ->exists()
                || $lockedVariant->physical_stock > 0
                || $lockedVariant->reserved_stock > 0;

            if ($hasHistory) {
                return false;
            }

            $sku = $lockedVariant->sku;
            $lockedVariant->delete();
            return $sku;
        });

        if ($deletedSku === false) {
            return back()->with('error', "Varian SKU {$variant->sku} tidak dapat dihapus karena sudah memiliki riwayat stok atau pesanan.");
        }

        if ($deletedSku === null) {
            return back()->with('error', 'Varian tidak ditemukan.');
        }

        return back()->with('success', "Varian SKU {$deletedSku} berhasil dihapus.");
    }
}
