<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\StockOpnameSession;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockOpnameService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockOpnameTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Warehouse $warehouse;
    protected \App\Models\WarehouseLocation $location;
    protected Category $category;
    protected Product $product;
    protected ProductVariant $variantA;
    protected ProductVariant $variantB;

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
            'code' => 'WH-SO',
            'name' => 'Gudang Stock Opname',
            'type' => 'warehouse',
            'is_active' => true,
        ]);
        $this->location = \App\Models\WarehouseLocation::create([
            'warehouse_id' => $this->warehouse->id,
            'code' => 'RAK-SO-1',
            'name' => 'Rak Stock Opname 1',
            'is_active' => true,
        ]);

        $this->category = Category::create([
            'name' => 'Dress Anak',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'category_id' => $this->category->id,
            'code' => 'PRD-SO-001',
            'name' => 'Dress Bunga Matahari',
            'base_price' => 160000,
            'cost_price' => 80000,
            'is_active' => true,
        ]);

        $this->variantA = ProductVariant::create([
            'product_id' => $this->product->id,
            'sku' => 'SKU-SO-A-S-PINK',
            'size' => 'S',
            'color' => 'Pink',
            'additional_price' => 0,
            'physical_stock' => 100,
            'reserved_stock' => 0,
            'is_active' => true,
        ]);

        $this->variantB = ProductVariant::create([
            'product_id' => $this->product->id,
            'sku' => 'SKU-SO-B-M-BLUE',
            'size' => 'M',
            'color' => 'Blue',
            'additional_price' => 5000,
            'physical_stock' => 50,
            'reserved_stock' => 0,
            'is_active' => true,
        ]);
    }

    // ─── Session Creation ────────────────────────────────────────────

    public function test_create_stock_opname_session_with_snapshot(): void
    {
        /** @var StockOpnameService $service */
        $service = app(StockOpnameService::class);

        $session = $service->createSession(
            warehouse: $this->warehouse,
            title: 'Pemeriksaan Rutin Oktober',
            sessionDate: '2026-10-15',
            notes: 'Test session',
            creator: $this->admin,
        );

        $this->assertNotNull($session->session_number);
        $this->assertEquals('draft', $session->status);
        $this->assertEquals($this->admin->id, $session->created_by);

        // Session should snapshot all active variants
        $this->assertEquals(2, $session->items()->count());

        // Check variant A snapshot
        $itemA = $session->items()->where('product_variant_id', $this->variantA->id)->first();
        $this->assertNotNull($itemA);
        $this->assertEquals(100, $itemA->system_stock);
        $this->assertNull($itemA->physical_count);
        $this->assertEquals(0, $itemA->difference_units);
        $this->assertEquals(80000.00, (float) $itemA->cost_price);

        // Check variant B snapshot
        $itemB = $session->items()->where('product_variant_id', $this->variantB->id)->first();
        $this->assertEquals(50, $itemB->system_stock);
    }

    public function test_create_session_with_selected_variants_only(): void
    {
        $service = app(StockOpnameService::class);

        $session = $service->createSession(
            warehouse: $this->warehouse,
            title: 'Pemeriksaan Parsial',
            sessionDate: '2026-10-15',
            notes: null,
            creator: $this->admin,
            variantIds: [$this->variantA->id],
        );

        // Only 1 variant should be snapshotted
        $this->assertEquals(1, $session->items()->count());
        $this->assertTrue($session->items()->where('product_variant_id', $this->variantA->id)->exists());
        $this->assertFalse($session->items()->where('product_variant_id', $this->variantB->id)->exists());
    }

    // ─── Physical Count & Discrepancy Calculation ────────────────────

    public function test_discrepancy_formula_selisih_equals_fisik_minus_sistem(): void
    {
        $service = app(StockOpnameService::class);

        $session = $service->createSession(
            warehouse: $this->warehouse,
            title: 'Test Discrepancy',
            sessionDate: '2026-10-15',
            notes: null,
            creator: $this->admin,
        );

        $itemA = $session->items()->where('product_variant_id', $this->variantA->id)->first();
        $itemB = $session->items()->where('product_variant_id', $this->variantB->id)->first();

        // Save counts: variant A physical = 97 (deficit of -3), variant B physical = 55 (surplus of +5)
        $service->saveCounts($session, [
            $itemA->id => ['physical_count' => 97, 'notes' => 'Kurang 3 unit'],
            $itemB->id => ['physical_count' => 55, 'notes' => 'Lebih 5 unit'],
        ]);

        $itemA->refresh();
        $itemB->refresh();
        $session->refresh();

        // Test formula: Selisih = Fisik - Sistem
        $this->assertEquals(97, $itemA->physical_count);
        $this->assertEquals(-3, $itemA->difference_units); // 97 - 100 = -3
        $this->assertEquals(-240000.00, (float) $itemA->difference_value); // -3 * 80000 = -240000

        $this->assertEquals(55, $itemB->physical_count);
        $this->assertEquals(5, $itemB->difference_units); // 55 - 50 = +5
        $this->assertEquals(400000.00, (float) $itemB->difference_value); // +5 * 80000 = +400000

        // Status should transition to in_progress
        $this->assertEquals('in_progress', $session->status);
    }

    public function test_discrepancy_zero_when_physical_equals_system(): void
    {
        $service = app(StockOpnameService::class);

        $session = $service->createSession(
            warehouse: $this->warehouse,
            title: 'Test Match',
            sessionDate: '2026-10-15',
            notes: null,
            creator: $this->admin,
        );

        $itemA = $session->items()->where('product_variant_id', $this->variantA->id)->first();

        $service->saveCounts($session, [
            $itemA->id => ['physical_count' => 100], // same as system
        ]);

        $itemA->refresh();
        $this->assertEquals(0, $itemA->difference_units);
        $this->assertEquals(0.00, (float) $itemA->difference_value);
        $this->assertEquals('match', $itemA->discrepancy_status);
    }

    public function test_discrepancy_value_uses_cost_price_not_selling_price(): void
    {
        $service = app(StockOpnameService::class);

        $session = $service->createSession(
            warehouse: $this->warehouse,
            title: 'Test Value HPP',
            sessionDate: '2026-10-15',
            notes: null,
            creator: $this->admin,
        );

        $itemA = $session->items()->where('product_variant_id', $this->variantA->id)->first();

        $service->saveCounts($session, [
            $itemA->id => ['physical_count' => 98], // deficit of -2
        ]);

        $itemA->refresh();

        // HPP for this product is 80000, selling price is 160000
        // Value should use HPP: -2 * 80000 = -160000
        // NOT selling price: -2 * 160000 = -320000
        $expectedValue = -2 * 80000;
        $this->assertEquals($expectedValue, (float) $itemA->difference_value);
    }

    // ─── Session Completion ──────────────────────────────────────────

    public function test_complete_count_transitions_status(): void
    {
        $service = app(StockOpnameService::class);

        $session = $service->createSession(
            warehouse: $this->warehouse,
            title: 'Test Complete',
            sessionDate: '2026-10-15',
            notes: null,
            creator: $this->admin,
        );

        $service->completeCount($session, $this->admin);

        $session->refresh();
        $this->assertEquals('completed', $session->status);
        $this->assertEquals($this->admin->id, $session->completed_by);
        $this->assertNotNull($session->completed_at);
    }

    // ─── Adjustment Application ──────────────────────────────────────

    public function test_apply_adjustments_corrects_physical_stock(): void
    {
        $service = app(StockOpnameService::class);

        $session = $service->createSession(
            warehouse: $this->warehouse,
            title: 'Test Adjustment',
            sessionDate: '2026-10-15',
            notes: null,
            creator: $this->admin,
        );

        $itemA = $session->items()->where('product_variant_id', $this->variantA->id)->first();
        $itemB = $session->items()->where('product_variant_id', $this->variantB->id)->first();

        // Count: A has deficit (-3), B has surplus (+5)
        $service->saveCounts($session, [
            $itemA->id => ['physical_count' => 97],
            $itemB->id => ['physical_count' => 55],
        ]);

        $service->completeCount($session, $this->admin);

        // Apply adjustment
        $adjustment = $service->applyAdjustments(
            session: $session,
            reason: 'Koreksi berdasarkan hasil hitung fisik rutin',
            approver: $this->admin,
        );

        $session->refresh();
        $this->variantA->refresh();
        $this->variantB->refresh();

        // Session is now adjusted
        $this->assertEquals('adjusted', $session->status);
        $this->assertNotNull($adjustment->adjustment_number);

        // Physical stock should be corrected to match physical count
        // variantA: was 100, difference=-3 => new stock = 100 + (-3) = 97
        $this->assertEquals(97, $this->variantA->physical_stock);

        // variantB: was 50, difference=+5 => new stock = 50 + (+5) = 55
        $this->assertEquals(55, $this->variantB->physical_stock);

        // Stock movements should be created
        $this->assertDatabaseHas('stock_movements', [
            'product_variant_id' => $this->variantA->id,
            'type' => 'stock_opname_correction',
            'quantity' => -3,
            'stock_before' => 100,
            'stock_after' => 97,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_variant_id' => $this->variantB->id,
            'type' => 'stock_opname_correction',
            'quantity' => 5,
            'stock_before' => 50,
            'stock_after' => 55,
        ]);
    }

    public function test_double_adjustment_is_prevented(): void
    {
        $service = app(StockOpnameService::class);

        $session = $service->createSession(
            warehouse: $this->warehouse,
            title: 'Test No Double Adjust',
            sessionDate: '2026-10-15',
            notes: null,
            creator: $this->admin,
        );

        $itemA = $session->items()->where('product_variant_id', $this->variantA->id)->first();
        $service->saveCounts($session, [
            $itemA->id => ['physical_count' => 95],
        ]);

        $service->completeCount($session, $this->admin);

        // First adjustment (should succeed)
        $service->applyAdjustments($session, 'First correction', $this->admin);

        $session->refresh();
        $this->assertEquals('adjusted', $session->status);

        // Second adjustment attempt (should throw exception)
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('sudah pernah disesuaikan');

        $service->applyAdjustments($session, 'Duplicate correction attempt', $this->admin);
    }

    // ─── Admin Web Route Tests ───────────────────────────────────────

    public function test_admin_can_view_stock_opname_list(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.stock_opname.index'));
        $response->assertStatus(200);
    }

    public function test_admin_can_view_create_session_page(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.stock_opname.create'));
        $response->assertStatus(200);
    }

    public function test_admin_can_store_new_session_via_post(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.stock_opname.store'), [
            'warehouse_id' => $this->warehouse->id,
            'warehouse_location_id' => $this->location->id,
            'session_date' => '2026-10-15',
            'title' => 'SO via Web Form',
            'scope' => 'all',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('stock_opname_sessions', [
            'title' => 'SO via Web Form',
            'warehouse_id' => $this->warehouse->id,
            'warehouse_location_id' => $this->location->id,
        ]);
    }
}
