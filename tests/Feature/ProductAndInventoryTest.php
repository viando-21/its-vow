<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductAndInventoryTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Warehouse $warehouse;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Vow',
            'email' => 'admin@itsvow.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->warehouse = Warehouse::create([
            'code' => 'WH-UTM',
            'name' => 'Gudang Test Utama',
            'type' => 'warehouse',
            'address' => 'Jl. Test No.1',
            'is_active' => true,
        ]);

        $this->category = Category::create([
            'name' => 'Dress Anak Test',
            'description' => 'Kategori test',
            'is_active' => true,
        ]);
    }

    protected function createProductWithVariant(
        int $physicalStock = 50,
        int $reservedStock = 0,
        float $basePrice = 150000,
        float $costPrice = 75000
    ): ProductVariant {
        $product = Product::create([
            'category_id' => $this->category->id,
            'code' => 'PRD-TEST-' . uniqid(),
            'name' => 'Dress Bunga Test',
            'description' => 'Dress test untuk unit testing.',
            'base_price' => $basePrice,
            'cost_price' => $costPrice,
            'is_active' => true,
        ]);

        return ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-TEST-' . strtoupper(uniqid()),
            'size' => 'M',
            'color' => 'Pink',
            'additional_price' => 0,
            'physical_stock' => $physicalStock,
            'reserved_stock' => $reservedStock,
            'min_stock_threshold' => 5,
            'is_active' => true,
        ]);
    }

    // ─── Product CRUD Tests ──────────────────────────────────────────

    public function test_admin_can_view_product_list(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.products.index'));
        $response->assertStatus(200);
    }

    public function test_admin_can_create_product(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'category_id' => $this->category->id,
            'code' => 'PRD-NEW-001',
            'name' => 'Romper Sailor',
            'description' => 'Romper bermotif sailor yang cute.',
            'base_price' => 175000,
            'cost_price' => 85000,
            'is_active' => true,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('products', [
            'code' => 'PRD-NEW-001',
            'name' => 'Romper Sailor',
        ]);
    }

    public function test_admin_can_add_variant_to_product(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'code' => 'PRD-VAR-001',
            'name' => 'Baju Polkadot',
            'base_price' => 120000,
            'cost_price' => 60000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.variants.store', $product), [
            'sku' => 'SKU-POLKA-S-PINK',
            'size' => 'S',
            'color' => 'Pink',
            'additional_price' => 0,
            'physical_stock' => 25,
            'min_stock_threshold' => 3,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('product_variants', [
            'sku' => 'SKU-POLKA-S-PINK',
            'product_id' => $product->id,
            'physical_stock' => 25,
        ]);
    }

    // ─── Available Stock Calculation (physical - reserved) ───────────

    public function test_available_stock_equals_physical_minus_reserved(): void
    {
        $variant = $this->createProductWithVariant(physicalStock: 100, reservedStock: 15);

        $this->assertEquals(85, $variant->available_stock);
    }

    public function test_available_stock_is_zero_when_fully_reserved(): void
    {
        $variant = $this->createProductWithVariant(physicalStock: 10, reservedStock: 10);

        $this->assertEquals(0, $variant->available_stock);
    }

    public function test_available_stock_never_goes_negative(): void
    {
        // Edge case: reserved exceeds physical (should not happen, but test guard)
        $variant = $this->createProductWithVariant(physicalStock: 5, reservedStock: 10);

        $this->assertEquals(0, $variant->available_stock);
    }

    // ─── Inventory Service: Stock In ─────────────────────────────────

    public function test_stock_in_increases_physical_stock(): void
    {
        $variant = $this->createProductWithVariant(physicalStock: 50);
        $service = app(InventoryService::class);

        $movement = $service->addStockIn(
            variant: $variant,
            quantity: 30,
            warehouse: $this->warehouse,
            notes: 'Penerimaan stok dari supplier',
            user: $this->admin,
        );

        $variant->refresh();

        $this->assertEquals(80, $variant->physical_stock);
        $this->assertEquals('stock_in', $movement->type);
        $this->assertEquals(30, $movement->quantity);
        $this->assertEquals(50, $movement->stock_before);
        $this->assertEquals(80, $movement->stock_after);
    }

    // ─── Inventory Service: Stock Out ────────────────────────────────

    public function test_stock_out_decreases_physical_stock(): void
    {
        $variant = $this->createProductWithVariant(physicalStock: 50);
        $service = app(InventoryService::class);

        $movement = $service->recordStockOut(
            variant: $variant,
            quantity: 10,
            warehouse: $this->warehouse,
            notes: 'Barang rusak/afkir',
            user: $this->admin,
        );

        $variant->refresh();

        $this->assertEquals(40, $variant->physical_stock);
        $this->assertEquals('stock_out', $movement->type);
        $this->assertEquals(-10, $movement->quantity);
    }

    public function test_stock_out_fails_when_insufficient_available_stock(): void
    {
        $variant = $this->createProductWithVariant(physicalStock: 5, reservedStock: 3);
        $service = app(InventoryService::class);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Stok tersedia tidak mencukupi');

        $service->recordStockOut(
            variant: $variant,
            quantity: 5, // available = 5 - 3 = 2
            warehouse: $this->warehouse,
        );
    }

    // ─── Price Calculation ───────────────────────────────────────────

    public function test_variant_price_equals_base_plus_additional(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'code' => 'PRD-PRICE',
            'name' => 'Test Price',
            'base_price' => 150000,
            'cost_price' => 75000,
            'is_active' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-PRICE-XL',
            'size' => 'XL',
            'color' => 'Blue',
            'additional_price' => 10000,
            'physical_stock' => 10,
            'reserved_stock' => 0,
            'is_active' => true,
        ]);

        $this->assertEquals(160000.0, $variant->price);
    }

    public function test_variant_cost_price_comes_from_parent_product(): void
    {
        $variant = $this->createProductWithVariant(costPrice: 82500);

        $this->assertEquals(82500.0, $variant->cost_price);
    }

    // ─── Low Stock Detection ─────────────────────────────────────────

    public function test_low_stock_detection(): void
    {
        $variant = $this->createProductWithVariant(physicalStock: 3);
        // min_stock_threshold defaults to 5 in createProductWithVariant

        $this->assertTrue($variant->isLowStock());
    }

    public function test_not_low_stock_when_above_threshold(): void
    {
        $variant = $this->createProductWithVariant(physicalStock: 50);

        $this->assertFalse($variant->isLowStock());
    }

    public function test_out_of_stock_detection(): void
    {
        $variant = $this->createProductWithVariant(physicalStock: 0, reservedStock: 0);

        $this->assertTrue($variant->isOutOfStock());
    }
}
