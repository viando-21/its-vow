<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'exists:categories,slug'],
            'size' => ['nullable', 'string', 'max:50'],
            'color' => ['nullable', 'string', 'max:50'],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0'],
            'sort' => ['nullable', 'in:latest,price_asc,price_desc,best_seller,name_asc'],
        ], [
            'q.max' => 'Kata kunci pencarian maksimal 100 karakter.',
            'category.exists' => 'Kategori yang dipilih tidak tersedia.',
        ]);

        $categories = Category::where('is_active', true)->withCount(['products' => function ($q) {
            $q->where('is_active', true);
        }])->get();

        $query = Product::with(['category', 'primaryImage', 'variants' => function ($q) {
            $q->where('is_active', true);
        }])->where('is_active', true);

        // Search by name or code
        if ($search = ($validated['q'] ?? null)) {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped) {
                $q->where('name', 'like', "%{$escaped}%")
                  ->orWhere('code', 'like', "%{$escaped}%")
                  ->orWhere('description', 'like', "%{$escaped}%");
            });
        }

        // Filter by Category
        if ($categorySlug = ($validated['category'] ?? null)) {
            $query->whereHas('category', function ($q) use ($categorySlug) {
                $q->where('slug', $categorySlug)->where('is_active', true);
            });
        }

        // Filter by Size
        if ($size = ($validated['size'] ?? null)) {
            $query->whereHas('variants', function ($q) use ($size) {
                $q->where('is_active', true)->where('size', $size);
            });
        }

        // Filter by Color
        if ($color = ($validated['color'] ?? null)) {
            $query->whereHas('variants', function ($q) use ($color) {
                $q->where('is_active', true)->where('color', $color);
            });
        }

        // Filter by Price range
        if (isset($validated['min_price'])) {
            $query->where('base_price', '>=', (int) $validated['min_price']);
        }
        if (isset($validated['max_price'])) {
            $query->where('base_price', '<=', (int) $validated['max_price']);
        }

        // Filter by in-stock only
        if ($request->boolean('in_stock')) {
            $query->whereHas('variants', function ($q) {
                $q->where('is_active', true)->whereRaw('(physical_stock - reserved_stock) > 0');
            });
        }

        // Sorting
        $sort = $validated['sort'] ?? 'latest';
        match($sort) {
            'price_asc' => $query->orderBy('base_price', 'asc'),
            'price_desc' => $query->orderBy('base_price', 'desc'),
            'best_seller' => $query->orderByDesc('is_best_seller')->latest(),
            'name_asc' => $query->orderBy('name', 'asc'),
            default => $query->latest(),
        };

        $products = $query->paginate(12)->withQueryString();

        // Distinct available sizes and colors for filter badges (exclude inactive/soft-deleted products)
        $availableSizes = ProductVariant::where('is_active', true)
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->distinct()
            ->pluck('size')
            ->sort()
            ->values();
        $availableColors = ProductVariant::where('is_active', true)
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->distinct()
            ->pluck('color')
            ->sort()
            ->values();

        return view('shop.index', compact('products', 'categories', 'availableSizes', 'availableColors', 'sort'));
    }

    public function show(string $slug)
    {
        $product = Product::with([
            'category',
            'images',
            'variants' => function ($q) {
                $q->where('is_active', true);
            }
        ])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $relatedProducts = Product::with(['category', 'primaryImage', 'variants' => function ($q) {
            $q->where('is_active', true);
        }])
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('is_active', true)
            ->take(4)
            ->get();

        // Collect available sizes, colors, and SKU mapping for JS reactive selection
        $variantsData = $product->variants->map(function ($variant) {
            return [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'size' => $variant->size,
                'color' => $variant->color,
                'color_code' => $variant->color_code,
                'price' => $variant->price,
                'price_formatted' => 'Rp ' . number_format($variant->price, 0, ',', '.'),
                'physical_stock' => $variant->physical_stock,
                'reserved_stock' => $variant->reserved_stock,
                'available_stock' => $variant->available_stock,
                'is_out_of_stock' => $variant->isOutOfStock(),
            ];
        });

        return view('shop.show', compact('product', 'relatedProducts', 'variantsData'));
    }
}
