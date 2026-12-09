<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\StockOpnameSession;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\MidtransService;
use App\Services\StockOpnameService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterAuditScenariosTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $customer1;
    protected User $customer2;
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

        $this->customer1 = User::create([
            'name' => 'Siti Rahma',
            'email' => 'siti@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->customer2 = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->warehouse = Warehouse::create([
            'code' => 'WH-TEST',
            'name' => 'Gudang Uji Coba',
            'type' => 'warehouse',
            'address' => 'Jl. Uji No. 12',
            'is_active' => true,
        ]);

        $this->category = Category::create([
            'name' => 'Pakaian Anak Test',
            'slug' => 'pakaian-anak-test',
            'description' => 'Kategori test master audit',
            'is_active' => true,
        ]);
    }

    protected function createProductVariant(int $physical = 20, float $basePrice = 150000, float $costPrice = 75000): ProductVariant
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'code' => 'PRD-' . uniqid(),
            'name' => 'Dress Katun Bunga',
            'base_price' => $basePrice,
            'cost_price' => $costPrice,
            'is_active' => true,
        ]);

        return ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-' . strtoupper(uniqid()),
            'size' => 'M',
            'color' => 'Sage Green',
            'additional_price' => 0,
            'physical_stock' => $physical,
            'reserved_stock' => 0,
            'min_stock_threshold' => 3,
            'is_active' => true,
        ]);
    }

    // ─── SKENARIO 1: PENJUALAN BERHASIL (E2E) ───────────────────────────

    public function test_scenario_1_successful_sale_e2e_flow(): void
    {
        $variant = $this->createProductVariant(physical: 10, basePrice: 150000, costPrice: 75000);

        // 1. Customer adds to cart
        $this->actingAs($this->customer1)->post(route('cart.add'), [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertRedirect(route('cart.index'));

        // 2. Customer proceeds to checkout
        $checkoutResponse = $this->actingAs($this->customer1)->post(route('checkout.process'), [
            'customer_name' => 'Siti Rahma',
            'customer_email' => 'siti@example.com',
            'customer_phone' => '08123456789',
            'shipping_address' => 'Jl. Test No. 99',
            'shipping_province' => 'Jawa Timur',
            'shipping_city' => 'Surabaya',
            'shipping_postal_code' => '60111',
            'shipping_courier' => 'JNE / SiCepat Reguler (2-3 Hari)',
        ]);

        $order = Order::where('customer_email', 'siti@example.com')->latest()->first();
        $this->assertNotNull($order);
        $checkoutResponse->assertRedirect(route('orders.payment', $order));

        // 3. Stock is safely reserved (physical: 10, reserved: 2, available: 8)
        $variant->refresh();
        $this->assertEquals(10, $variant->physical_stock);
        $this->assertEquals(2, $variant->reserved_stock);
        $this->assertEquals(8, $variant->available_stock);

        // 4. Midtrans sends Settlement Webhook with valid SHA512 signature
        $serverKey = config('services.midtrans.server_key', env('MIDTRANS_SERVER_KEY', ''));
        $statusCode = '200';
        $grossAmount = number_format($order->total_amount, 2, '.', '');
        $signature = hash('sha512', $order->order_number . $statusCode . $grossAmount . $serverKey);

        $webhookPayload = [
            'order_id' => $order->order_number,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
            'transaction_id' => 'TRX-E2E-001',
            'payment_type' => 'bank_transfer',
            'va_numbers' => [['bank' => 'bca', 'va_number' => '1234567890']],
        ];

        $webhookResponse = $this->postJson(route('webhook.midtrans'), $webhookPayload);
        $webhookResponse->assertStatus(200);

        // 5. Stock is now officially deducted (physical: 8, reserved: 0, available: 8)
        $variant->refresh();
        $this->assertEquals(8, $variant->physical_stock);
        $this->assertEquals(0, $variant->reserved_stock);
        $this->assertEquals(8, $variant->available_stock);

        // 6. Online sale movement is logged with cost_price
        $saleMovement = StockMovement::where('product_variant_id', $variant->id)
            ->where('type', StockMovement::TYPE_ONLINE_SALE)
            ->first();
        $this->assertNotNull($saleMovement);
        $this->assertEquals(-2, $saleMovement->quantity);

        // 7. Order status is PAID and Awaiting Processing
        $order->refresh();
        $this->assertEquals(Order::PAYMENT_PAID, $order->payment_status);
        $this->assertEquals(Order::FULFILL_AWAITING_PROCESSING, $order->fulfillment_status);

        // 8. Admin updates fulfillment status sequentially: PROCESSING -> SHIPPED
        $this->actingAs($this->admin)->patch(route('admin.orders.fulfillment', $order), [
            'fulfillment_status' => Order::FULFILL_PROCESSING,
        ])->assertRedirect();

        $this->actingAs($this->admin)->patch(route('admin.orders.fulfillment', $order), [
            'fulfillment_status' => Order::FULFILL_SHIPPED,
            'courier_name' => 'SiCepat Reguler',
            'tracking_number' => 'SC123456789ID',
            'notes' => 'Paket sudah diserahkan ke kurir.',
        ])->assertRedirect();

        $order->refresh();
        $this->assertEquals(Order::FULFILL_SHIPPED, $order->fulfillment_status);
        $this->assertNotNull($order->shipment);
        $this->assertEquals('SC123456789ID', $order->shipment->tracking_number);

        // 9. Customer views own order detail
        $this->actingAs($this->customer1)->get(route('orders.show', $order))->assertStatus(200);
    }

    // ─── SKENARIO 2: PEMBAYARAN KEDALUWARSA / GAGAL ────────────────────

    public function test_scenario_2_expired_payment_releases_reservation(): void
    {
        $variant = $this->createProductVariant(physical: 15);

        // Customer checkout 3 units
        $this->actingAs($this->customer1)->post(route('cart.add'), [
            'variant_id' => $variant->id,
            'quantity' => 3,
        ]);

        $this->actingAs($this->customer1)->post(route('checkout.process'), [
            'customer_name' => 'Siti Rahma',
            'customer_email' => 'siti@example.com',
            'customer_phone' => '08123456789',
            'shipping_address' => 'Jl. Test No. 99',
            'shipping_province' => 'Jawa Timur',
            'shipping_city' => 'Surabaya',
            'shipping_postal_code' => '60111',
            'shipping_courier' => 'JNE / SiCepat Reguler (2-3 Hari)',
        ]);

        $order = Order::where('customer_email', 'siti@example.com')->latest()->first();

        // Stock reserved
        $variant->refresh();
        $this->assertEquals(3, $variant->reserved_stock);
        $this->assertEquals(12, $variant->available_stock);

        // Midtrans Webhook: EXPIRE
        $serverKey = config('services.midtrans.server_key', env('MIDTRANS_SERVER_KEY', ''));
        $statusCode = '202';
        $grossAmount = number_format($order->total_amount, 2, '.', '');
        $signature = hash('sha512', $order->order_number . $statusCode . $grossAmount . $serverKey);

        $webhookPayload = [
            'order_id' => $order->order_number,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'expire',
            'transaction_id' => 'TRX-EXPIRE-001',
        ];

        $this->postJson(route('webhook.midtrans'), $webhookPayload)->assertStatus(200);

        // Reservation safely released, physical stock stays 15!
        $variant->refresh();
        $this->assertEquals(15, $variant->physical_stock);
        $this->assertEquals(0, $variant->reserved_stock);
        $this->assertEquals(15, $variant->available_stock);

        $order->refresh();
        $this->assertEquals(Order::PAYMENT_EXPIRED, $order->payment_status);
        $this->assertEquals(Order::FULFILL_CANCELLED, $order->fulfillment_status);
    }

    // ─── SKENARIO 3: STOCK OPNAME & FORMULA KOREKSI ────────────────────

    public function test_scenario_3_stock_opname_discrepancy_and_idempotent_adjustment(): void
    {
        $vMatch   = $this->createProductVariant(physical: 10, costPrice: 50000); // 10 fisik -> 0
        $vSurplus = $this->createProductVariant(physical: 10, costPrice: 60000); // 13 fisik -> +3
        $vDeficit = $this->createProductVariant(physical: 10, costPrice: 70000); // 7 fisik  -> -3
        $vZero    = $this->createProductVariant(physical: 10, costPrice: 80000); // 0 fisik  -> -10
        $vNew     = $this->createProductVariant(physical: 0, costPrice: 90000);  // 5 fisik  -> +5

        /** @var StockOpnameService $soService */
        $soService = app(StockOpnameService::class);

        $session = $soService->createSession(
            warehouse: $this->warehouse,
            title: 'Audit Master Uji Selisih',
            sessionDate: now()->toDateString(),
            notes: 'Test semua skenario selisih stok',
            creator: $this->admin,
            variantIds: [$vMatch->id, $vSurplus->id, $vDeficit->id, $vZero->id, $vNew->id]
        );

        $items = $session->items()->get()->keyBy('product_variant_id');

        $countsData = [
            $items[$vMatch->id]->id   => ['physical_count' => 10, 'notes' => 'Cocok'],
            $items[$vSurplus->id]->id => ['physical_count' => 13, 'notes' => 'Surplus +3'],
            $items[$vDeficit->id]->id => ['physical_count' => 7,  'notes' => 'Defisit -3'],
            $items[$vZero->id]->id    => ['physical_count' => 0,  'notes' => 'Fisik habis -10'],
            $items[$vNew->id]->id     => ['physical_count' => 5,  'notes' => 'Barang baru tercatat +5'],
        ];

        $soService->saveCounts($session, $countsData);

        // Verify exact discrepancy formula: Selisih Unit = Fisik - Sistem
        // Nilai Selisih = Selisih Unit * HPP
        $items = $session->items()->get()->keyBy('product_variant_id');

        $this->assertEquals(0, $items[$vMatch->id]->difference_units);
        $this->assertEquals(0.00, $items[$vMatch->id]->difference_value);

        $this->assertEquals(3, $items[$vSurplus->id]->difference_units);
        $this->assertEquals(3 * 60000, $items[$vSurplus->id]->difference_value);

        $this->assertEquals(-3, $items[$vDeficit->id]->difference_units);
        $this->assertEquals(-3 * 70000, $items[$vDeficit->id]->difference_value);

        $this->assertEquals(-10, $items[$vZero->id]->difference_units);
        $this->assertEquals(-10 * 80000, $items[$vZero->id]->difference_value);

        $this->assertEquals(5, $items[$vNew->id]->difference_units);
        $this->assertEquals(5 * 90000, $items[$vNew->id]->difference_value);

        // Complete count and apply adjustments
        $soService->completeCount($session, $this->admin);
        $adjustment = $soService->applyAdjustments($session, 'Persetujuan audit selisih', $this->admin);

        $this->assertNotNull($adjustment);

        // Verify physical stock reflects adjustments in database
        $vMatch->refresh();
        $vSurplus->refresh();
        $vDeficit->refresh();
        $vZero->refresh();
        $vNew->refresh();

        $this->assertEquals(10, $vMatch->physical_stock);
        $this->assertEquals(13, $vSurplus->physical_stock);
        $this->assertEquals(7, $vDeficit->physical_stock);
        $this->assertEquals(0, $vZero->physical_stock);
        $this->assertEquals(5, $vNew->physical_stock);

        // Guard against duplicate adjustments (Idempotency)
        $this->expectException(\Exception::class);
        $soService->applyAdjustments($session, 'Duplicate adjustment try', $this->admin);
    }

    // ─── SKENARIO 4: PENCEGAHAN OVERSELLING ──────────────────────────────

    public function test_scenario_4_overselling_prevention(): void
    {
        $variant = $this->createProductVariant(physical: 2); // Hanya ada 2 unit

        // Customer attempts to purchase 5 units
        $this->actingAs($this->customer1)->post(route('cart.add'), [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        // Maliciously update cart item quantity to 5
        $cart = \App\Models\Cart::where('user_id', $this->customer1->id)->first();
        $item = $cart->items->first();
        $item->quantity = 5;
        $item->save();

        // Attempt checkout
        $response = $this->actingAs($this->customer1)->post(route('checkout.process'), [
            'customer_name' => 'Siti Rahma',
            'customer_email' => 'siti@example.com',
            'customer_phone' => '08123456789',
            'shipping_address' => 'Jl. Test No. 99',
            'shipping_province' => 'Jawa Timur',
            'shipping_city' => 'Surabaya',
            'shipping_postal_code' => '60111',
            'shipping_courier' => 'JNE / SiCepat Reguler (2-3 Hari)',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('orders', [
            'customer_email' => 'siti@example.com',
        ]);

        // Stock remains unreserved
        $variant->refresh();
        $this->assertEquals(2, $variant->physical_stock);
        $this->assertEquals(0, $variant->reserved_stock);
    }

    // ─── SKENARIO 5: PENCEGAHAN PEMBAYARAN GANDA (IDEMPOTENSI) ───────────

    public function test_scenario_5_duplicate_payment_notification_idempotency(): void
    {
        $variant = $this->createProductVariant(physical: 10);

        /** @var InventoryService $invService */
        $invService = app(InventoryService::class);
        /** @var MidtransService $midtransService */
        $midtransService = app(MidtransService::class);

        $order = Order::create([
            'order_number' => 'VOW-DUP-TEST-001',
            'user_id' => $this->customer1->id,
            'warehouse_id' => $this->warehouse->id,
            'customer_name' => 'Siti Rahma',
            'customer_email' => 'siti@example.com',
            'customer_phone' => '08123456789',
            'shipping_address' => 'Jl. Test No. 1',
            'shipping_province' => 'Jatim',
            'shipping_city' => 'Surabaya',
            'shipping_postal_code' => '60111',
            'shipping_courier' => 'Reguler',
            'subtotal' => 150000,
            'shipping_cost' => 20000,
            'discount_amount' => 0,
            'total_amount' => 170000,
            'payment_status' => Order::PAYMENT_PENDING,
            'fulfillment_status' => Order::FULFILL_UNPAID,
            'is_stock_deducted' => false,
            'is_reservation_released' => false,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'sku' => $variant->sku,
            'size' => $variant->size,
            'color' => $variant->color,
            'cost_price' => $variant->cost_price,
            'unit_price' => $variant->price,
            'quantity' => 2,
            'subtotal' => 150000,
        ]);

        $invService->reserveStockForOrder($order);

        $serverKey = config('services.midtrans.server_key', env('MIDTRANS_SERVER_KEY', ''));
        $statusCode = '200';
        $grossAmount = '170000.00';
        $signature = hash('sha512', $order->order_number . $statusCode . $grossAmount . $serverKey);

        $webhookPayload = [
            'order_id' => $order->order_number,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
            'transaction_id' => 'TRX-DUP-001',
        ];

        // First notification
        $res1 = $midtransService->processNotification($webhookPayload);
        $this->assertEquals('success', $res1['status']);

        $variant->refresh();
        $this->assertEquals(8, $variant->physical_stock); // 10 - 2 = 8

        // Second duplicate notification (simulate duplicate webhook delivery)
        $res2 = $midtransService->processNotification($webhookPayload);
        $this->assertEquals('success', $res2['status']);

        // Physical stock MUST STILL be 8 (never deducted a second time!)
        $variant->refresh();
        $this->assertEquals(8, $variant->physical_stock);

        $salesMovements = StockMovement::where('product_variant_id', $variant->id)
            ->where('type', StockMovement::TYPE_ONLINE_SALE)
            ->count();
        $this->assertEquals(1, $salesMovements); // Exactly ONE movement!
    }

    // ─── SECURITY & AUTHORIZATION TESTS ──────────────────────────────────

    public function test_security_idor_customer_cannot_view_or_cancel_other_customer_order(): void
    {
        $orderCustomer1 = Order::create([
            'order_number' => 'VOW-IDOR-001',
            'user_id' => $this->customer1->id,
            'warehouse_id' => $this->warehouse->id,
            'customer_name' => 'Siti',
            'customer_email' => 'siti@example.com',
            'customer_phone' => '08123456789',
            'shipping_address' => 'Jl. Test',
            'shipping_province' => 'Jatim',
            'shipping_city' => 'Surabaya',
            'shipping_postal_code' => '60111',
            'shipping_courier' => 'Reguler',
            'subtotal' => 100000,
            'shipping_cost' => 20000,
            'total_amount' => 120000,
            'payment_status' => Order::PAYMENT_PENDING,
            'fulfillment_status' => Order::FULFILL_UNPAID,
        ]);

        // Customer 2 tries to view Customer 1's order
        $response = $this->actingAs($this->customer2)->get(route('orders.show', $orderCustomer1));
        $response->assertStatus(403);

        // Customer 2 tries to cancel Customer 1's order
        $cancelResponse = $this->actingAs($this->customer2)->post(route('orders.cancel', $orderCustomer1));
        $cancelResponse->assertStatus(403);
    }

    public function test_security_fake_midtrans_webhook_rejected(): void
    {
        $order = Order::create([
            'order_number' => 'VOW-FAKE-001',
            'user_id' => $this->customer1->id,
            'warehouse_id' => $this->warehouse->id,
            'customer_name' => 'Siti',
            'customer_email' => 'siti@example.com',
            'customer_phone' => '08123456789',
            'shipping_address' => 'Jl. Test',
            'shipping_province' => 'Jatim',
            'shipping_city' => 'Surabaya',
            'shipping_postal_code' => '60111',
            'shipping_courier' => 'Reguler',
            'subtotal' => 100000,
            'shipping_cost' => 20000,
            'total_amount' => 120000,
            'payment_status' => Order::PAYMENT_PENDING,
            'fulfillment_status' => Order::FULFILL_UNPAID,
        ]);

        $fakePayload = [
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => '120000.00',
            'signature_key' => 'THIS_IS_A_FORGED_INVALID_SIGNATURE',
            'transaction_status' => 'settlement',
        ];

        $response = $this->postJson(route('webhook.midtrans'), $fakePayload);
        $response->assertStatus(400);

        $order->refresh();
        $this->assertEquals(Order::PAYMENT_PENDING, $order->payment_status);
    }
}
