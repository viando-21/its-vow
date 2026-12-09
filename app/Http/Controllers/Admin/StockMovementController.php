<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StockMovementController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    public function index(Request $request)
    {
        $warehouses = Warehouse::where('is_active', true)->get();
        $locations = WarehouseLocation::where('is_active', true)->orderBy('code')->get();

        $query = StockMovement::with(['productVariant.product', 'warehouse', 'location', 'user']);

        if ($search = $request->input('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('movement_number', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%")
                  ->orWhereHas('productVariant', function ($v) use ($search) {
                      $v->where('sku', 'like', "%{$search}%")
                        ->orWhereHas('product', function ($p) use ($search) {
                            $p->where('name', 'like', "%{$search}%");
                        });
                  });
            });
        }

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        if ($locationId = $request->input('warehouse_location_id')) {
            $query->where('warehouse_location_id', $locationId);
        }

        if ($warehouseId = $request->input('warehouse_id')) {
            $query->where('warehouse_id', $warehouseId);
        }

        if ($startDate = $request->input('start_date')) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate = $request->input('end_date')) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $movements = $query->latest()->paginate(20)->withQueryString();

        return view('admin.inventory.movements', compact('movements', 'warehouses', 'locations'));
    }

    public function createStockIn()
    {
        $variants = ProductVariant::with('product')
            ->where('is_active', true)
            ->whereHas('product', fn ($q) => $q->whereNull('deleted_at'))
            ->get();
        $warehouses = Warehouse::with('locations')->where('is_active', true)->orderBy('id')->get();
        $store = $warehouses->first();
        $locations = WarehouseLocation::where('is_active', true)->orderBy('code')->get();

        return view('admin.inventory.stock_in', compact('variants', 'warehouses', 'store', 'locations'));
    }

    public function storeStockIn(Request $request)
    {
        $validated = $request->validate([
            'product_variant_id' => ['required', Rule::exists('product_variants', 'id')->whereNull('deleted_at')],
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'warehouse_location_id' => [
                'required',
                'exists:warehouse_locations,id',
                Rule::when($request->filled('warehouse_id'), [
                    Rule::exists('warehouse_locations', 'id')->where('warehouse_id', $request->input('warehouse_id')),
                ]),
            ],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['required', 'string', 'max:255'],
        ], [
            'product_variant_id.required' => 'Pilihlah SKU varian produk.',
            'warehouse_location_id.required' => 'Rak penyimpanan toko wajib dipilih.',
            'warehouse_location_id.exists' => 'Rak penyimpanan toko tidak valid.',
            'quantity.required' => 'Jumlah stok masuk wajib diisi.',
            'quantity.integer' => 'Jumlah stok masuk harus berupa bilangan bulat.',
            'quantity.min' => 'Jumlah stok masuk minimal 1 unit.',
            'notes.required' => 'Catatan / keterangan stok masuk wajib diisi.',
            'notes.max' => 'Keterangan maksimal 255 karakter.',
        ]);

        $variant = ProductVariant::with('product')->findOrFail($validated['product_variant_id']);
        if (!$variant->product || $variant->product->trashed()) {
            return back()->withInput()->with('error', 'Produk untuk varian ini sudah dihapus/diarsipkan dan tidak dapat ditambah stok.');
        }

        $location = WarehouseLocation::findOrFail($validated['warehouse_location_id']);
        $warehouse = !empty($validated['warehouse_id'])
            ? Warehouse::findOrFail($validated['warehouse_id'])
            : $location->warehouse;

        if (!$location->is_active || !$warehouse->is_active) {
            return back()->withInput()->with('error', 'Toko atau rak penyimpanan yang dipilih sedang nonaktif.');
        }

        $this->inventoryService->addStockIn(
            variant: $variant,
            quantity: (int) $validated['quantity'],
            warehouse: $warehouse,
            location: $location,
            notes: $validated['notes'],
            user: Auth::user()
        );

        return redirect()->route('admin.inventory.movements')
            ->with('success', "Stok masuk sebanyak {$validated['quantity']} unit untuk SKU {$variant->sku} di rak {$location->code} berhasil dicatat.");
    }

    public function createStockOut()
    {
        $variants = ProductVariant::with(['product', 'inventoryBalances.location'])
            ->where('is_active', true)
            ->whereHas('product', fn ($q) => $q->whereNull('deleted_at'))
            ->get();
        $warehouses = Warehouse::with('locations')->where('is_active', true)->orderBy('id')->get();
        $store = $warehouses->first();
        $locations = WarehouseLocation::where('is_active', true)->orderBy('code')->get();

        return view('admin.inventory.stock_out', compact('variants', 'warehouses', 'store', 'locations'));
    }

    public function storeStockOut(Request $request)
    {
        $validated = $request->validate([
            'product_variant_id' => ['required', Rule::exists('product_variants', 'id')->whereNull('deleted_at')],
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'warehouse_location_id' => [
                'required',
                'exists:warehouse_locations,id',
                Rule::when($request->filled('warehouse_id'), [
                    Rule::exists('warehouse_locations', 'id')->where('warehouse_id', $request->input('warehouse_id')),
                ]),
            ],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['required', 'string', 'max:255'],
        ], [
            'product_variant_id.required' => 'Pilihlah SKU varian produk.',
            'warehouse_location_id.required' => 'Rak penyimpanan toko wajib dipilih.',
            'warehouse_location_id.exists' => 'Rak penyimpanan toko tidak valid.',
            'quantity.required' => 'Jumlah stok keluar wajib diisi.',
            'quantity.integer' => 'Jumlah stok keluar harus berupa bilangan bulat.',
            'quantity.min' => 'Jumlah stok keluar minimal 1 unit.',
            'notes.required' => 'Alasan pengeluaran stok wajib diisi.',
            'notes.max' => 'Keterangan maksimal 255 karakter.',
        ]);

        $variant = ProductVariant::with('product')->findOrFail($validated['product_variant_id']);
        if (!$variant->product || $variant->product->trashed()) {
            return back()->withInput()->with('error', 'Produk untuk varian ini sudah dihapus/diarsipkan.');
        }

        $location = WarehouseLocation::findOrFail($validated['warehouse_location_id']);
        $warehouse = !empty($validated['warehouse_id'])
            ? Warehouse::findOrFail($validated['warehouse_id'])
            : $location->warehouse;

        if (!$location->is_active || !$warehouse->is_active) {
            return back()->withInput()->with('error', 'Toko atau rak penyimpanan yang dipilih sedang nonaktif.');
        }

        try {
            $this->inventoryService->recordStockOut(
                variant: $variant,
                quantity: (int) $validated['quantity'],
                warehouse: $warehouse,
                location: $location,
                notes: $validated['notes'],
                user: Auth::user()
            );

            return redirect()->route('admin.inventory.movements')
                ->with('success', "Pengeluaran stok sebanyak {$validated['quantity']} unit untuk SKU {$variant->sku} dari rak {$location->code} berhasil dicatat.");
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }
}
