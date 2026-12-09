<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutAndPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;
    protected User $admin;
    protected Warehouse $warehouse;
    protected ProductVariant $variant;
    protected Product $product;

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

        $this->customer = User::create([
            'name' => 'Siti Aisyah',
            'email' => 'siti@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->warehouse = Warehouse::create([
            'code' => 'WH-MAIN',
            'name' => 'Gudang Utama',
            'type' => 'warehouse',
            'is_active' => true,
        ]);

        $category = Category::create([
            'name' => 'Dress',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'category_id' => $category->id,
            'code' => 'PRD-PAY-001',
            'name' => 'Dress Sakura',
            'base_price' => 185000,
            'cost_price' => 90000,
            'is_active' => true,
        ]);

        $this->variant = ProductVariant::create([
            'product_id' => $this->product->id,
            'sku' => 'SKU-PAY-SAKURA-M-PINK',
            'size' => 'M',
            'color' => 'Pink',
            'additional_price' => 0,
            'physical_stock' => 50,
            'reserved_stock' => 0,
            'min_stock_threshold' => 5,
            'is_active' => true,
        ]);
    }

    protected function createOrderWithReservation(int $quantity = 3): Order
    {
        $unitPrice = $this->variant->price;
        $subtotal = $unitPrice * $quantity;
        $shippingCost = 20000;
        $total = $subtotal + $shippingCost;

        $order = Order::create([
            'order_number' => 'ORD-TEST-' . strtoupper(uniqid()),
            'user_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'customer_name' => $this->customer->name,
            'customer_email' => $this->customer->email,
            'customer_phone' => '081234567890',
            'shipping_address' => 'Jl. Kenanga No. 5',
            'shipping_city' => 'Surabaya',
            'shipping_province' => 'Jawa Timur',
            'shipping_postal_code' => '60234',
            'shipping_courier' => 'Reguler',
            'subtotal' => $subtotal,
            'shipping_cost' => $shippingCost,
            'discount_amount' => 0,
            'total_amount' => $total,
            'payment_status' => Order::PAYMENT_PENDING,
            'fulfillment_status' => Order::FULFILL_UNPAID,
            'reserved_until' => now()->addHour(),
            'is_stock_deducted' => false,
            'is_reservation_released' => false,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $this->variant->id,
            'product_name' => $this->product->name,
            'sku' => $this->variant->sku,
            'size' => $this->variant->size,
            'color' => $this->variant->color,
            'cost_price' => $this->product->cost_price,
            'unit_price' => $unitPrice,
            'quantity' => $quantity,
            'subtotal' => $subtotal,
        ]);

        // Reserve stock
        $inventoryService = app(InventoryService::class);
        $inventoryService->reserveStockForOrder($order);

        return $order->fresh(['items']);
    }

    // ─── Reservation Tests ───────────────────────────────────────────

    public function test_stock_reservation_increases_reserved_stock(): void
    {
        $order = $this->createOrderWithReservation(quantity: 3);

        $this->variant->refresh();

        // physical_stock should remain 50
        $this->assertEquals(50, $this->variant->physical_stock);
        // reserved_stock should be 3
        $this->assertEquals(3, $this->variant->reserved_stock);
        // available_stock should be 50 - 3 = 47
        $this->assertEquals(47, $this->variant->available_stock);

        // A reservation movement should exist
        $this->assertDatabaseHas('stock_movements', [
            'product_variant_id' => $this->variant->id,
            'type' => StockMovement::TYPE_RESERVATION,
            'quantity' => 3,
        ]);
    }

    public function test_reservation_fails_when_insufficient_stock(): void
    {
        // Set available stock to 2
        $this->variant->update(['physical_stock' => 2, 'reserved_stock' => 0]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Stok tidak mencukupi');

        $this->createOrderWithReservation(quantity: 5);
    }

    // ─── Reservation Release ─────────────────────────────────────────

    public function test_release_reservation_on_cancellation(): void
    {
        $order = $this->createOrderWithReservation(quantity: 3);

        $this->variant->refresh();
        $this->assertEquals(3, $this->variant->reserved_stock);

        $inventoryService = app(InventoryService::class);
        $inventoryService->releaseReservation($order);

        $this->variant->refresh();
        $order->refresh();

        // Reserved stock should go back to 0
        $this->assertEquals(0, $this->variant->reserved_stock);
        // Physical stock remains unchanged
        $this->assertEquals(50, $this->variant->physical_stock);
        // is_reservation_released flag should be set
        $this->assertTrue($order->is_reservation_released);
    }

    public function test_double_release_is_idempotent(): void
    {
        $order = $this->createOrderWithReservation(quantity: 3);

        $inventoryService = app(InventoryService::class);

        // First release
        $inventoryService->releaseReservation($order);
        $this->variant->refresh();
        $this->assertEquals(0, $this->variant->reserved_stock);

        // Second release should be a no-op
        $order->refresh();
        $result = $inventoryService->releaseReservation($order);
        $this->assertTrue($result);

        $this->variant->refresh();
        $this->assertEquals(0, $this->variant->reserved_stock);
    }

    // ─── Payment & Idempotent Stock Deduction ────────────────────────

    public function test_stock_deduction_on_successful_payment(): void
    {
        $order = $this->createOrderWithReservation(quantity: 3);

        $this->variant->refresh();
        $this->assertEquals(50, $this->variant->physical_stock);
        $this->assertEquals(3, $this->variant->reserved_stock);

        $inventoryService = app(InventoryService::class);
        $inventoryService->deductStockOnPaymentSuccess($order);

        $this->variant->refresh();
        $order->refresh();

        // Physical stock should decrease by 3: 50 - 3 = 47
        $this->assertEquals(47, $this->variant->physical_stock);
        // Reserved stock should be 0 (released during deduction)
        $this->assertEquals(0, $this->variant->reserved_stock);
        // is_stock_deducted flag should be set
        $this->assertTrue($order->is_stock_deducted);
        // is_reservation_released flag should be set
        $this->assertTrue($order->is_reservation_released);

        // Should have an online_sale movement
        $this->assertDatabaseHas('stock_movements', [
            'product_variant_id' => $this->variant->id,
            'type' => StockMovement::TYPE_ONLINE_SALE,
            'quantity' => -3,
            'stock_before' => 50,
            'stock_after' => 47,
        ]);
    }

    public function test_duplicate_deduction_is_prevented_idempotent(): void
    {
        $order = $this->createOrderWithReservation(quantity: 3);

        $inventoryService = app(InventoryService::class);

        // First deduction
        $inventoryService->deductStockOnPaymentSuccess($order);

        $this->variant->refresh();
        $this->assertEquals(47, $this->variant->physical_stock);

        // Simulate a duplicate webhook calling deduction again
        $order->refresh();
        $result = $inventoryService->deductStockOnPaymentSuccess($order);
        $this->assertTrue($result);

        // Stock should NOT decrease again (still 47, not 44)
        $this->variant->refresh();
        $this->assertEquals(47, $this->variant->physical_stock);

        // Only ONE online_sale movement should exist
        $onlineSaleCount = StockMovement::where('product_variant_id', $this->variant->id)
            ->where('type', StockMovement::TYPE_ONLINE_SALE)
            ->count();
        $this->assertEquals(1, $onlineSaleCount);
    }

    // ─── Midtrans Webhook Signature Verification ─────────────────────

    public function test_midtrans_signature_verification_valid(): void
    {
        $midtransService = app(MidtransService::class);

        $orderId = 'ORD-TEST-001';
        $statusCode = '200';
        $grossAmount = '185000.00';
        $serverKey = config('services.midtrans.server_key', env('MIDTRANS_SERVER_KEY', 'SB-Mid-server-TESTING'));

        $validSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        $this->assertTrue(
            $midtransService->verifySignature($orderId, $statusCode, $grossAmount, $validSignature)
        );
    }

    public function test_midtrans_signature_verification_invalid(): void
    {
        $midtransService = app(MidtransService::class);

        $orderId = 'ORD-TEST-001';
        $statusCode = '200';
        $grossAmount = '185000.00';
        $fakeSignature = hash('sha512', 'tampered-data');

        $this->assertFalse(
            $midtransService->verifySignature($orderId, $statusCode, $grossAmount, $fakeSignature)
        );
    }

    // ─── Midtrans Webhook Notification Processing ────────────────────

    public function test_webhook_processes_settlement_and_deducts_stock(): void
    {
        $order = $this->createOrderWithReservation(quantity: 2);

        $serverKey = config('services.midtrans.server_key', env('MIDTRANS_SERVER_KEY', 'SB-Mid-server-TESTING'));
        $statusCode = '200';
        $grossAmount = (string) round($order->total_amount, 2);
        $validSignature = hash('sha512', $order->order_number . $statusCode . $grossAmount . $serverKey);

        $midtransService = app(MidtransService::class);

        $result = $midtransService->processNotification([
            'order_id' => $order->order_number,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $validSignature,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'transaction_id' => 'mt-txn-' . uniqid(),
            'payment_type' => 'bank_transfer',
        ]);

        $order->refresh();
        $this->variant->refresh();

        $this->assertEquals('success', $result['status']);
        $this->assertEquals(Order::PAYMENT_PAID, $order->payment_status);
        $this->assertEquals(Order::FULFILL_AWAITING_PROCESSING, $order->fulfillment_status);
        $this->assertTrue($order->is_stock_deducted);

        // Stock should be deducted: 50 - 2 = 48
        $this->assertEquals(48, $this->variant->physical_stock);
    }

    public function test_webhook_rejects_invalid_signature(): void
    {
        $order = $this->createOrderWithReservation(quantity: 1);

        $midtransService = app(MidtransService::class);

        $result = $midtransService->processNotification([
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => (string) round($order->total_amount, 2),
            'signature_key' => 'fake-invalid-signature-key',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'transaction_id' => 'mt-txn-fake',
            'payment_type' => 'bank_transfer',
        ]);

        $order->refresh();

        $this->assertEquals('error', $result['status']);
        // Order should remain pending
        $this->assertEquals(Order::PAYMENT_PENDING, $order->payment_status);
        $this->assertFalse($order->is_stock_deducted);
    }

    public function test_webhook_releases_reservation_on_expiry(): void
    {
        $order = $this->createOrderWithReservation(quantity: 2);

        $this->variant->refresh();
        $this->assertEquals(2, $this->variant->reserved_stock);

        $serverKey = config('services.midtrans.server_key', env('MIDTRANS_SERVER_KEY', 'SB-Mid-server-TESTING'));
        $statusCode = '407';
        $grossAmount = (string) round($order->total_amount, 2);
        $validSignature = hash('sha512', $order->order_number . $statusCode . $grossAmount . $serverKey);

        $midtransService = app(MidtransService::class);

        $result = $midtransService->processNotification([
            'order_id' => $order->order_number,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $validSignature,
            'transaction_status' => 'expire',
            'fraud_status' => null,
            'transaction_id' => 'mt-txn-expire',
            'payment_type' => 'bank_transfer',
        ]);

        $order->refresh();
        $this->variant->refresh();

        $this->assertEquals('success', $result['status']);
        $this->assertEquals(Order::PAYMENT_EXPIRED, $order->payment_status);
        $this->assertEquals(Order::FULFILL_CANCELLED, $order->fulfillment_status);

        // Reserved stock should be released back
        $this->assertEquals(0, $this->variant->reserved_stock);
        // Physical stock should remain the same (not deducted)
        $this->assertEquals(50, $this->variant->physical_stock);
        $this->assertTrue($order->is_reservation_released);
    }

    // ─── Webhook CSRF Exemption ──────────────────────────────────────

    public function test_webhook_endpoint_is_csrf_exempt(): void
    {
        // Post to webhook without CSRF token should NOT get 419 (CSRF mismatch)
        $response = $this->postJson('/webhook/midtrans', [
            'order_id' => 'NON-EXISTENT',
            'status_code' => '200',
            'gross_amount' => '0',
            'signature_key' => 'test',
            'transaction_status' => 'settlement',
        ]);

        // Should NOT be 419 (CSRF error). Any other status is acceptable
        $this->assertNotEquals(419, $response->getStatusCode());
    }
}
