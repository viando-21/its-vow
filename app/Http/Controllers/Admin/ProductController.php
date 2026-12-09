<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\InventoryBalance;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\StockOpnameItem;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    public function index(Request $request)
    {
        $categories = Category::all();

        $query = Product::with(['category', 'primaryImage', 'variants']);

        if ($search = $request->input('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($catId = $request->input('category_id')) {
            $query->where('category_id', $catId);
        }

        if ($request->has('status') && $request->input('status') !== '') {
            $query->where('is_active', (bool) $request->input('status'));
        }

        $products = $query->latest()->paginate(15)->withQueryString();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create()
    {
        $categories = Category::where('is_active', true)->get();
        $warehouses = Warehouse::where('is_active', true)->get();

        return view('admin.products.create', compact('categories', 'warehouses'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'code' => ['required', 'string', 'max:50', 'unique:products,code'],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'material_care' => ['nullable', 'string'],
            'base_price' => ['required', 'integer', 'min:1'],
            'cost_price' => ['required', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'is_new_arrival' => ['nullable', 'boolean'],
            'is_best_seller' => ['nullable', 'boolean'],
            'images.*' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            // Variants input
            'variants' => ['nullable', 'array'],
            'variants.*.sku' => ['required_with:variants', 'string', 'max:80', 'distinct', 'unique:product_variants,sku'],
            'variants.*.size' => ['required_with:variants', 'string', 'max:50'],
            'variants.*.color' => ['required_with:variants', 'string', 'max:50'],
            'variants.*.color_code' => ['nullable', 'string', 'max:10'],
            'variants.*.additional_price' => ['nullable', 'integer', 'min:0'],
            'variants.*.min_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'variants.*.initial_stock' => ['nullable', 'integer', 'min:0'],
            'variants.*.physical_stock' => ['nullable', 'integer', 'min:0'],
            'variants.*.warehouse_location_id' => ['nullable', 'integer', 'exists:warehouse_locations,id'],
        ], [
            'category_id.required' => 'Kategori produk wajib dipilih.',
            'code.required' => 'Kode produk wajib diisi.',
            'code.unique' => 'Kode produk ini sudah digunakan.',
            'name.required' => 'Nama produk wajib diisi.',
            'name.max' => 'Nama produk maksimal 100 karakter.',
            'base_price.required' => 'Harga jual wajib diisi.',
            'base_price.integer' => 'Harga jual harus berupa bilangan bulat.',
            'base_price.min' => 'Harga jual harus lebih dari 0.',
            'cost_price.required' => 'Harga modal (HPP) wajib diisi.',
            'cost_price.integer' => 'Harga modal (HPP) harus berupa bilangan bulat.',
            'cost_price.min' => 'Harga modal (HPP) harus lebih dari 0.',
        ]);

        $defaultWarehouse = Warehouse::where('is_active', true)->first();

        DB::transaction(function () use ($validated, $request, $defaultWarehouse) {
            $product = Product::create([
                'category_id' => $validated['category_id'],
                'code' => strtoupper($validated['code']),
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name'] . '-' . Str::random(5)),
                'description' => $validated['description'] ?? null,
                'material_care' => $validated['material_care'] ?? null,
                'base_price' => $validated['base_price'],
                'cost_price' => $validated['cost_price'],
                'is_active' => $request->boolean('is_active', true),
                'is_featured' => $request->boolean('is_featured'),
                'is_new_arrival' => $request->boolean('is_new_arrival', true),
                'is_best_seller' => $request->boolean('is_best_seller'),
            ]);

            // Save uploaded images
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $index => $file) {
                    $path = $file->store('products', 'public');
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $path,
                        'is_primary' => $index === 0,
                        'sort_order' => $index,
                    ]);
                }
            }

            // Create Variants and Initial Stock
            if (!empty($validated['variants'])) {
                foreach ($validated['variants'] as $vData) {
                    $initialStock = (int) ($vData['initial_stock'] ?? $vData['physical_stock'] ?? 0);

                    $variant = ProductVariant::create([
                        'product_id' => $product->id,
                        'sku' => strtoupper($vData['sku']),
                        'size' => $vData['size'],
                        'color' => $vData['color'],
                        'color_code' => $vData['color_code'] ?? '#CCCCCC',
                        'additional_price' => $vData['additional_price'] ?? 0,
                        'physical_stock' => $initialStock,
                        'reserved_stock' => 0,
                        'min_stock_threshold' => $vData['min_stock_threshold'] ?? 5,
                        'is_active' => true,
                    ]);

                    if ($defaultWarehouse && $initialStock > 0) {
                        $locationId = $vData['warehouse_location_id'] ?? null;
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
                            'notes' => "Stok awal varian {$variant->sku}",
                        ]);
                    }
                }
            }
        });

        return redirect()->route('admin.products.index')
            ->with('success', 'Produk dan variasi SKU berhasil ditambahkan ke inventaris.');
    }

    public function edit(Product $product)
    {
        $product->load(['category', 'images', 'variants']);
        $categories = Category::where('is_active', true)->get();
        $warehouses = Warehouse::where('is_active', true)->get();

        return view('admin.products.edit', compact('product', 'categories', 'warehouses'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'code' => ['required', 'string', 'max:50', 'unique:products,code,' . $product->id],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'material_care' => ['nullable', 'string'],
            'base_price' => ['required', 'integer', 'min:1'],
            'cost_price' => ['required', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'is_new_arrival' => ['nullable', 'boolean'],
            'is_best_seller' => ['nullable', 'boolean'],
            'images.*' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ], [
            'name.max' => 'Nama produk maksimal 100 karakter.',
            'base_price.integer' => 'Harga jual harus berupa bilangan bulat.',
            'base_price.min' => 'Harga jual harus lebih dari 0.',
            'cost_price.integer' => 'Harga modal (HPP) harus berupa bilangan bulat.',
            'cost_price.min' => 'Harga modal (HPP) harus lebih dari 0.',
        ]);

        DB::transaction(function () use ($validated, $request, $product) {
            $product->update([
                'category_id' => $validated['category_id'],
                'code' => strtoupper($validated['code']),
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'material_care' => $validated['material_care'] ?? null,
                'base_price' => $validated['base_price'],
                'cost_price' => $validated['cost_price'],
                'is_active' => $request->boolean('is_active'),
                'is_featured' => $request->boolean('is_featured'),
                'is_new_arrival' => $request->boolean('is_new_arrival'),
                'is_best_seller' => $request->boolean('is_best_seller'),
            ]);

            // Save new images
            if ($request->hasFile('images')) {
                $maxSort = (int) $product->images()->max('sort_order');
                foreach ($request->file('images') as $index => $file) {
                    $path = $file->store('products', 'public');
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $path,
                        'is_primary' => $product->images()->count() === 0,
                        'sort_order' => $maxSort + $index + 1,
                    ]);
                }
            }
        });

        return redirect()->route('admin.products.edit', $product)
            ->with('success', 'Data produk berhasil diperbarui.');
    }

    public function deleteImage(ProductImage $image)
    {
        $productId = $image->product_id;
        Storage::disk('public')->delete($image->image_path);
        $image->delete();

        return back()->with('success', 'Foto produk berhasil dihapus.');
    }

    public function setPrimaryImage(ProductImage $image)
    {
        ProductImage::where('product_id', $image->product_id)->update(['is_primary' => false]);
        $image->update(['is_primary' => true]);

        return back()->with('success', 'Foto utama produk berhasil diubah.');
    }

    public function destroy(Product $product)
    {
        $variantIds = $product->variants()->withTrashed()->pluck('id');

        $hasStockHistory = $variantIds->isNotEmpty() && (
            StockMovement::whereIn('product_variant_id', $variantIds)->exists()
            || StockOpnameItem::whereIn('product_variant_id', $variantIds)->exists()
            || ProductVariant::withTrashed()->whereIn('id', $variantIds)
                ->where(fn ($q) => $q->where('physical_stock', '>', 0)->orWhere('reserved_stock', '>', 0))
                ->exists()
        );

        $hasOrderHistory = $variantIds->isNotEmpty()
            && \App\Models\OrderItem::whereIn('product_variant_id', $variantIds)->exists();

        if ($hasStockHistory || $hasOrderHistory) {
            return redirect()->route('admin.products.index')
                ->with('error', "Produk {$product->name} tidak dapat dihapus karena sudah memiliki riwayat stok atau pesanan.");
        }

        DB::transaction(function () use ($product) {
            $product->is_active = false;
            $product->save();
            $product->variants()->update(['is_active' => false]);
            $product->variants()->delete();
            $product->delete();
        });

        return redirect()->route('admin.products.index')
            ->with('success', "Produk {$product->name} berhasil dihapus / diarsipkan.");
    }
}
