<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\InventoryBalance;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Models\StockOpnameItem;
use App\Models\StockOpnameSession;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Services\AnalyticsService;
use App\Services\ExportService;
use App\Services\InventoryService;
use App\Services\MidtransService;
use App\Services\StockOpnameService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;
use ZipArchive;

class SecurityAuditHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function createUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => 'Test User',
            'email' => 'user-' . uniqid() . '@example.com',
            'phone' => '081234567890',
            'password' => bcrypt('Password123!'),
            'role' => 'customer',
            'is_active' => true,
            'email_verified_at' => now(),
        ], $overrides));
    }

    protected function createStoreAndRack(): array
    {
        $warehouse = Warehouse::create([
            'code' => 'TOKO-UTAMA',
            'name' => 'Toko Its Vow',
            'type' => 'store',
            'address' => 'Bakungan, Sleman',
            'is_active' => true,
        ]);

        $rack = WarehouseLocation::create([
            'warehouse_id' => $warehouse->id,
            'code' => 'RAK-A1',
            'name' => 'Rak Utama A1',
            'is_active' => true,
        ]);

        return [$warehouse, $rack];
    }

    protected function createVariant(int $stock = 10, float $price = 100000, float $cost = 50000): ProductVariant
    {
        $category = Category::firstOrCreate(
            ['slug' => 'dress-anak'],
            ['name' => 'Dress Anak', 'is_active' => true]
        );

        $product = Product::create([
            'category_id' => $category->id,
            'code' => 'PRD-' . strtoupper(uniqid()),
            'name' => 'Dress Katun Kids',
            'base_price' => $price,
            'cost_price' => $cost,
            'is_active' => true,
        ]);

        return ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-' . strtoupper(uniqid()),
            'size' => 'M',
            'color' => 'Sage',
            'additional_price' => 0,
            'physical_stock' => $stock,
            'reserved_stock' => 0,
            'min_stock_threshold' => 2,
            'is_active' => true,
        ]);
    }

    protected function createPendingOrder(User $customer, Warehouse $warehouse, ProductVariant $variant, int $qty = 2): Order
    {
        $subtotal = (float) $variant->price * $qty;
        $shipping = 20000;
        $order = Order::create([
            'order_number' => 'VOW-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6)),
            'user_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '081234567890',
            'shipping_address' => 'Jl. Kaliurang KM 8',
            'shipping_province' => 'DI Yogyakarta',
            'shipping_city' => 'Sleman',
            'shipping_postal_code' => '55581',
            'shipping_courier' => 'JNE / SiCepat Reguler (2-3 Hari)',
            'subtotal' => $subtotal,
            'shipping_cost' => $shipping,
            'discount_amount' => 0,
            'total_amount' => $subtotal + $shipping,
            'payment_status' => Order::PAYMENT_PENDING,
            'fulfillment_status' => Order::FULFILL_UNPAID,
            'reserved_until' => now()->addMinutes(60),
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
            'quantity' => $qty,
            'subtotal' => $subtotal,
        ]);

        app(InventoryService::class)->reserveStockForOrder($order->fresh('items'));

        return $order->fresh();
    }

    public function test_midtrans_webhook_fails_closed_when_server_key_is_empty(): void
    {
        config(['services.midtrans.server_key' => '']);

        [$warehouse] = $this->createStoreAndRack();
        $customer = $this->createUser();
        $variant = $this->createVariant(10);
        $order = $this->createPendingOrder($customer, $warehouse, $variant, 2);

        $grossAmount = (string) (int) round($order->total_amount);
        $forgedSignature = hash('sha512', $order->order_number . '200' . $grossAmount . '');

        $response = $this->postJson(route('webhook.midtrans'), [
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'signature_key' => $forgedSignature,
            'transaction_status' => 'settlement',
        ]);

        $response->assertStatus(400);
        $this->assertEquals(Order::PAYMENT_PENDING, $order->fresh()->payment_status);
    }

    public function test_midtrans_refund_reverses_paid_order_and_ignores_stale_webhooks(): void
    {
        config(['services.midtrans.server_key' => 'SB-Mid-server-TestKeyOnly']);

        [$warehouse, $rack] = $this->createStoreAndRack();
        $customer = $this->createUser();
        $variant = $this->createVariant(0);
        app(InventoryService::class)->addStockIn($variant, 10, $warehouse, $rack, 'Stok awal');
        $variant->refresh();

        $order = $this->createPendingOrder($customer, $warehouse, $variant, 3);
        $gross = (string) (int) round($order->total_amount);

        $sigSettle = hash('sha512', $order->order_number . '200' . $gross . 'SB-Mid-server-TestKeyOnly');
        $this->postJson(route('webhook.midtrans'), [
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => $gross,
            'signature_key' => $sigSettle,
            'transaction_status' => 'settlement',
            'transaction_id' => 'TRX-1',
            'payment_type' => 'qris',
        ])->assertStatus(200);

        $this->assertEquals(7, $variant->fresh()->physical_stock);
        $this->assertEquals(Order::PAYMENT_PAID, $order->fresh()->payment_status);

        // Stale pending/expire webhook must NOT overwrite Payment::transaction_status or Order
        $sigExpire = hash('sha512', $order->order_number . '407' . $gross . 'SB-Mid-server-TestKeyOnly');
        $this->postJson(route('webhook.midtrans'), [
            'order_id' => $order->order_number,
            'status_code' => '407',
            'gross_amount' => $gross,
            'signature_key' => $sigExpire,
            'transaction_status' => 'expire',
            'transaction_id' => 'TRX-1',
        ])->assertStatus(200);

        $this->assertEquals('settlement', Payment::where('order_id', $order->id)->value('transaction_status'));
        $this->assertEquals(Order::PAYMENT_PAID, $order->fresh()->payment_status);

        // Refund webhook reverses payment status, cancels fulfillment, and restores deducted stock
        $sigRefund = hash('sha512', $order->order_number . '200' . $gross . 'SB-Mid-server-TestKeyOnly');
        $this->postJson(route('webhook.midtrans'), [
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => $gross,
            'signature_key' => $sigRefund,
            'transaction_status' => 'refund',
            'transaction_id' => 'TRX-1',
        ])->assertStatus(200);

        $order->refresh();
        $this->assertEquals(Order::PAYMENT_REFUNDED, $order->payment_status);
        $this->assertEquals(Order::FULFILL_CANCELLED, $order->fulfillment_status);
        $this->assertFalse($order->is_stock_deducted);
        $this->assertEquals(10, $variant->fresh()->physical_stock);
    }

    public function test_midtrans_late_settlement_on_cancelled_order_flags_conflict(): void
    {
        config(['services.midtrans.server_key' => 'SB-Mid-server-TestKeyOnly']);

        [$warehouse] = $this->createStoreAndRack();
        $customer = $this->createUser();
        $variant = $this->createVariant(10);
        $order = $this->createPendingOrder($customer, $warehouse, $variant, 2);

        $this->actingAs($customer)->post(route('orders.cancel', $order))->assertRedirect();
        $this->assertEquals(Order::PAYMENT_CANCELLED, $order->fresh()->payment_status);
        $this->assertEquals(0, $variant->fresh()->reserved_stock);

        $gross = (string) (int) round($order->total_amount);
        $sigSettle = hash('sha512', $order->order_number . '200' . $gross . 'SB-Mid-server-TestKeyOnly');
        $resp = $this->postJson(route('webhook.midtrans'), [
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => $gross,
            'signature_key' => $sigSettle,
            'transaction_status' => 'settlement',
            'transaction_id' => 'TRX-LATE-1',
        ]);

        $resp->assertStatus(200)->assertJsonPath('data.status', 'conflict');
        $this->assertEquals(Order::PAYMENT_CANCELLED, $order->fresh()->payment_status);
        $this->assertEquals(10, $variant->fresh()->physical_stock);
        $this->assertEquals('late_settlement_conflict', Payment::where('order_id', $order->id)->value('transaction_status'));
    }

    public function test_admin_cancellation_of_paid_order_restores_stock_and_excludes_from_analytics(): void
    {
        config(['services.midtrans.server_key' => 'SB-Mid-server-TestKeyOnly']);

        [$warehouse, $rack] = $this->createStoreAndRack();
        $admin = $this->createUser(['role' => 'admin']);
        $customer = $this->createUser();
        $variant = $this->createVariant(0, 150000, 75000);
        app(InventoryService::class)->addStockIn($variant, 8, $warehouse, $rack, 'Awal');
        $variant->refresh();

        $order = $this->createPendingOrder($customer, $warehouse, $variant, 2);
        app(MidtransService::class)->processNotification([
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => (string) (int) round($order->total_amount),
            'signature_key' => hash('sha512', $order->order_number . '200' . (int) round($order->total_amount) . 'SB-Mid-server-TestKeyOnly'),
            'transaction_status' => 'settlement',
            'transaction_id' => 'TRX-PAID-1',
        ]);

        $this->assertEquals(6, $variant->fresh()->physical_stock);

        $this->actingAs($admin)->patch(route('admin.orders.fulfillment', $order), [
            'fulfillment_status' => Order::FULFILL_CANCELLED,
            'admin_notes' => 'Batal karena stok rusak sebelum kirim',
        ])->assertRedirect();

        $order->refresh();
        $this->assertEquals(Order::FULFILL_CANCELLED, $order->fulfillment_status);
        $this->assertEquals(Order::PAYMENT_REFUNDED, $order->payment_status);
        $this->assertFalse($order->is_stock_deducted);
        $this->assertEquals(8, $variant->fresh()->physical_stock);
        $this->assertEquals(8, InventoryBalance::where('product_variant_id', $variant->id)->where('warehouse_location_id', $rack->id)->value('physical_stock'));

        $metrics = app(AnalyticsService::class)->getDashboardMetrics();
        $this->assertEquals(0, $metrics['paid_orders_count']);
        $this->assertEquals(0.0, $metrics['total_sales_revenue']);
    }

    public function test_trust_proxies_ignores_spoofed_forwarded_headers_by_default(): void
    {
        $request = \Illuminate\Http\Request::create('/login', 'POST', [], [], [], [
            'REMOTE_ADDR' => '198.51.100.10',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.99',
            'HTTP_X_FORWARDED_HOST' => 'evil.attacker.test',
        ]);

        $this->assertEquals('198.51.100.10', $request->ip());
        $this->assertNotEquals('evil.attacker.test', $request->getHost());
    }

    public function test_responses_emit_clickjacking_and_content_type_headers(): void
    {
        $response = $this->get(route('home'));
        $response->assertStatus(200);
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Content-Security-Policy', "frame-ancestors 'self'");
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_google_oauth_blocks_unverified_email_admin_and_unverified_local_user(): void
    {
        // 1. Unverified email claim rejected
        $unverifiedGoogle = Mockery::mock(SocialiteUser::class);
        $unverifiedGoogle->shouldReceive('getId')->andReturn('g-unverified');
        $unverifiedGoogle->shouldReceive('getEmail')->andReturn('unverified@gmail.com');
        $unverifiedGoogle->shouldReceive('getName')->andReturn('Unverified');
        $unverifiedGoogle->shouldReceive('getAvatar')->andReturn(null);
        $unverifiedGoogle->user = ['email_verified' => false];

        $provider = Mockery::mock('Laravel\Socialite\Two\GoogleProvider');
        $provider->shouldReceive('user')->andReturn($unverifiedGoogle);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertGuest();

        // 2. Admin auto-linking via email rejected
        $admin = $this->createUser(['email' => 'boss@itsvow.com', 'role' => 'admin']);
        $adminGoogle = Mockery::mock(SocialiteUser::class);
        $adminGoogle->shouldReceive('getId')->andReturn('g-admin');
        $adminGoogle->shouldReceive('getEmail')->andReturn('boss@itsvow.com');
        $adminGoogle->shouldReceive('getName')->andReturn('Boss');
        $adminGoogle->shouldReceive('getAvatar')->andReturn(null);
        $adminGoogle->user = ['email_verified' => true];

        $providerAdmin = Mockery::mock('Laravel\Socialite\Two\GoogleProvider');
        $providerAdmin->shouldReceive('user')->andReturn($adminGoogle);
        Socialite::shouldReceive('driver')->with('google')->andReturn($providerAdmin);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertGuest();
        $this->assertNull($admin->fresh()->google_id);

        // 3. Pre-registered unverified local account cannot be hijacked via Google email link
        $unverifiedLocal = $this->createUser([
            'email' => 'victim@example.com',
            'email_verified_at' => null,
        ]);
        $localGoogle = Mockery::mock(SocialiteUser::class);
        $localGoogle->shouldReceive('getId')->andReturn('g-victim');
        $localGoogle->shouldReceive('getEmail')->andReturn('victim@example.com');
        $localGoogle->shouldReceive('getName')->andReturn('Victim');
        $localGoogle->shouldReceive('getAvatar')->andReturn(null);
        $localGoogle->user = ['email_verified' => true];

        $providerLocal = Mockery::mock('Laravel\Socialite\Two\GoogleProvider');
        $providerLocal->shouldReceive('user')->andReturn($localGoogle);
        Socialite::shouldReceive('driver')->with('google')->andReturn($providerLocal);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertGuest();
        $this->assertNull($unverifiedLocal->fresh()->google_id);
    }

    public function test_verification_auto_login_blocks_deactivated_user(): void
    {
        $user = $this->createUser([
            'email_verified_at' => null,
            'is_active' => false,
        ]);

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->get($url)->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_deactivated_user_and_admin_sessions_are_revoked_and_is_admin_checks_active(): void
    {
        $admin = $this->createUser(['role' => 'admin', 'is_active' => true]);
        $customer = $this->createUser(['role' => 'customer', 'is_active' => true]);

        $this->assertTrue($admin->isAdmin());
        $admin->is_active = false;
        $admin->save();
        $this->assertFalse($admin->fresh()->isAdmin());

        // Existing session belonging to deactivated user is invalidated by EnsureUserIsActive
        $this->actingAs($admin)->get(route('profile.edit'))
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $customer->update(['is_active' => false]);
        $this->actingAs($customer)->get(route('orders.index'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_password_reset_rotates_remember_token_and_purges_database_sessions(): void
    {
        $user = $this->createUser(['remember_token' => 'old-remember-token']);

        DB::table('sessions')->insert([
            'id' => 'stale-session-id-123',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('a:0:{}'),
            'last_activity' => time(),
        ]);

        $token = Password::createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewStrongPass99!',
            'password_confirmation' => 'NewStrongPass99!',
        ])->assertRedirect(route('login'));

        $this->assertNotEquals('old-remember-token', $user->fresh()->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'stale-session-id-123']);
    }

    public function test_stock_opname_adjustments_isolate_new_rack_balance_and_are_strictly_idempotent(): void
    {
        [$warehouse, $rackA] = $this->createStoreAndRack();
        $rackB = WarehouseLocation::create([
            'warehouse_id' => $warehouse->id,
            'code' => 'RAK-B1',
            'name' => 'Rak B1',
            'is_active' => true,
        ]);
        $admin = $this->createUser(['role' => 'admin']);
        $variant = $this->createVariant(0);

        // Add 10 units exclusively to Rack A
        $inv = app(InventoryService::class);
        $inv->addStockIn($variant, 10, $warehouse, $rackA, 'Stok awal Rak A');

        // Create rack-scoped opname on empty Rack B for this variant and count +3 units
        $opnameService = app(StockOpnameService::class);
        $session = $opnameService->createSession($warehouse, 'Opname Rak B', now()->toDateString(), null, $admin, [$variant->id], $rackB);
        $item = $session->items->first();
        $this->assertEquals(0, $item->system_stock);

        $opnameService->saveCounts($session, [$item->id => ['physical_count' => 3]]);
        $opnameService->completeCount($session->fresh(), $admin);

        // Simulate concurrent sale/stock-in before adjust (+2 stock arrives on Rack A)
        $inv->addStockIn($variant->fresh(), 2, $warehouse, $rackA, 'Stok masuk paralel');
        $this->assertEquals(12, $variant->fresh()->physical_stock);

        $adjustment = $opnameService->applyAdjustments($session->fresh(), 'Temuan barang baru di Rak B', $admin);
        $this->assertEquals(1, StockAdjustment::where('stock_opname_session_id', $session->id)->count());

        // Variant stock = 12 + 3 = 15; Rack A = 12; Rack B = 3 (NOT 13/15!)
        $this->assertEquals(15, $variant->fresh()->physical_stock);
        $this->assertEquals(12, InventoryBalance::where('product_variant_id', $variant->id)->where('warehouse_location_id', $rackA->id)->value('physical_stock'));
        $this->assertEquals(3, InventoryBalance::where('product_variant_id', $variant->id)->where('warehouse_location_id', $rackB->id)->value('physical_stock'));

        // Re-applying adjustment must throw and never create duplicate StockAdjustment
        $this->expectException(\Exception::class);
        $opnameService->applyAdjustments($session->fresh(), 'Ulangi', $admin);
    }

    public function test_warehouse_store_blocks_creating_second_warehouse(): void
    {
        [$warehouse] = $this->createStoreAndRack();
        $admin = $this->createUser(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.warehouses.store'), [
            'code' => 'WH-SECOND',
            'name' => 'Gudang Kedua',
            'type' => 'warehouse',
            'is_active' => true,
        ])->assertSessionHas('error');

        $this->assertEquals(1, Warehouse::count());
    }

    public function test_cart_merge_removes_out_of_stock_items_and_checkout_rejects_zero_quantity(): void
    {
        [$warehouse] = $this->createStoreAndRack();
        $user = $this->createUser(['password' => bcrypt('Password123!')]);
        $variant = $this->createVariant(2);

        // User already has variant in DB cart
        $userCart = Cart::create(['user_id' => $user->id]);
        CartItem::create([
            'cart_id' => $userCart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        // Separate guest session adds same variant, then stock drops to 0
        $guestSessionId = 'guest-session-merge-test';
        $guestCart = Cart::create(['session_id' => $guestSessionId]);
        CartItem::create([
            'cart_id' => $guestCart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ]);
        $variant->update(['physical_stock' => 0]);

        $authController = app(\App\Http\Controllers\AuthController::class);
        $method = new \ReflectionMethod($authController, 'mergeGuestCart');
        $method->setAccessible(true);
        $method->invoke($authController, $guestSessionId, $user);

        // Zero-stock item must be removed cleanly instead of persisted with quantity = 0
        $this->assertDatabaseMissing('cart_items', [
            'cart_id' => $userCart->id,
            'product_variant_id' => $variant->id,
        ]);

        // Direct checkout with forged zero-quantity cart item is also rejected
        $zeroCart = Cart::create(['user_id' => $this->createUser()->id]);
        CartItem::create(['cart_id' => $zeroCart->id, 'product_variant_id' => $variant->id, 'quantity' => 0]);

        $this->actingAs($zeroCart->user)->get(route('checkout.index'))
            ->assertRedirect(route('cart.index'));
        $this->actingAs($zeroCart->user)->post(route('checkout.process'), [
            'customer_name' => 'Test Zero',
            'customer_email' => 'zero@example.com',
            'customer_phone' => '081234567890',
            'shipping_address' => 'Jl. Test 1',
            'shipping_province' => 'DIY',
            'shipping_city' => 'Sleman',
            'shipping_postal_code' => '55581',
            'shipping_courier' => 'JNE / SiCepat Reguler (2-3 Hari)',
        ])->assertSessionHas('error');
    }

    public function test_soft_deleted_product_cascades_variants_and_is_blocked_everywhere(): void
    {
        [$warehouse, $rack] = $this->createStoreAndRack();
        $admin = $this->createUser(['role' => 'admin']);
        $customer = $this->createUser();
        $variant = $this->createVariant(0);
        $product = $variant->product;

        $this->actingAs($admin)->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertSoftDeleted('product_variants', ['id' => $variant->id]);

        // Stock in attempt blocked
        $this->actingAs($admin)->post(route('admin.inventory.stock_in.store'), [
            'product_variant_id' => $variant->id,
            'warehouse_id' => $warehouse->id,
            'warehouse_location_id' => $rack->id,
            'quantity' => 5,
            'notes' => 'Coba stok ulang produk terhapus',
        ])->assertSessionHasErrors('product_variant_id');

        // Cart add attempt blocked
        $this->actingAs($customer)->post(route('cart.add'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertSessionHasErrors('variant_id');

        $this->assertEquals(0, InventoryBalance::where('product_variant_id', $variant->id)->count());
        $this->assertEquals(0, CartItem::where('product_variant_id', $variant->id)->count());
    }

    public function test_xlsx_export_neutralizes_formula_injection_prefixes(): void
    {
        $exportService = app(ExportService::class);
        $response = $exportService->downloadExcel(
            'test_formula',
            'LAPORAN UJI',
            ['Periode: Hari Ini'],
            ['Nama Customer', 'Catatan'],
            [['=1+1', '+CMD("x")'], ['-SUM(A1)', "@SUM(1)"]]
        );

        $file = $response->getFile()->getPathname();
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($file) === true);
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($file);

        $this->assertIsString($sheetXml);
        $this->assertStringContainsString('<t>&apos;=1+1</t>', $sheetXml);
        $this->assertStringContainsString('<t>&apos;+CMD(&quot;x&quot;)</t>', $sheetXml);
        $this->assertStringContainsString('<t>&apos;-SUM(A1)</t>', $sheetXml);
        $this->assertStringContainsString('<t>&apos;@SUM(1)</t>', $sheetXml);
    }

    public function test_database_seeder_refuses_to_run_in_production_environment(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(\RuntimeException::class);
        (new DatabaseSeeder())->run();
    }

    public function test_all_public_and_admin_pages_render_cleanly_on_empty_database(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $warehouse = Warehouse::create([
            'code' => 'TOKO-UTAMA',
            'name' => 'Toko Its Vow',
            'type' => 'store',
            'address' => 'Bakungan, Sleman',
            'is_active' => true,
        ]);
        WarehouseLocation::create([
            'warehouse_id' => $warehouse->id,
            'code' => 'RAK-TEST',
            'name' => 'Rak Uji Modal',
            'is_active' => true,
        ]);
        Category::create(['name' => 'Dress Anak', 'slug' => 'dress-anak', 'is_active' => true]);

        foreach ([
            'home',
            'shop.index',
            'about',
            'contact',
            'privacy.policy',
            'terms.conditions',
            'shipping.policy',
            'return.policy',
            'login',
            'register',
            'password.request',
        ] as $publicRoute) {
            $this->get(route($publicRoute))->assertStatus(200);
        }

        $customer = $this->createUser();
        $this->actingAs($customer)->get(route('cart.index'))->assertStatus(200);

        foreach ([
            'admin.dashboard',
            'admin.categories.index',
            'admin.products.index',
            'admin.products.create',
            'admin.variants.index',
            'admin.warehouses.index',
            'admin.inventory.movements',
            'admin.inventory.stock_in',
            'admin.inventory.stock_out',
            'admin.stock_opname.index',
            'admin.stock_opname.create',
            'admin.orders.index',
            'admin.analytics.velocity',
            'admin.reports.index',
            'admin.settings.index',
        ] as $adminRoute) {
            $this->actingAs($admin)->get(route($adminRoute))->assertStatus(200);
        }

        foreach (['current_stock', 'stock_in', 'stock_out', 'stock_opname', 'stock_adjustments', 'sales', 'payments'] as $reportType) {
            $this->actingAs($admin)->get(route('admin.reports.index', [
                'type' => $reportType,
                'start_date' => now()->startOfMonth()->toDateString(),
                'end_date' => now()->toDateString(),
            ]))->assertStatus(200);
        }
    }

    public function test_custom_error_pages_render_for_403_404_419_500(): void
    {
        $this->get('/halaman-yang-tidak-pernah-ada-xyz')->assertStatus(404);

        $html403 = view('errors.403')->render();
        $html404 = view('errors.404')->render();
        $html419 = view('errors.419')->render();
        $html500 = view('errors.500')->render();

        $this->assertStringContainsString('403', $html403);
        $this->assertStringContainsString('404', $html404);
        $this->assertStringContainsString('419', $html419);
        $this->assertStringContainsString('500', $html500);
    }

    public function test_guest_is_redirected_to_login_from_cart_routes(): void
    {
        $this->get(route('cart.index'))->assertRedirect(route('login'));
        $this->post(route('cart.add'), [
            'product_variant_id' => 1,
            'quantity' => 1,
        ])->assertRedirect(route('login'));
    }

    public function test_order_fulfillment_enforces_strict_sequence(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $customer = $this->createUser(['role' => 'customer']);
        $warehouse = Warehouse::create([
            'code' => 'TOKO-UTAMA',
            'name' => 'Toko Its Vow',
            'type' => 'store',
            'address' => 'Bakungan, Sleman',
            'is_active' => true,
        ]);

        $order = Order::create([
            'order_number' => 'VOW-SEQ-001',
            'user_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '08123456789',
            'shipping_address' => 'Jl. Kaliurang Sleman',
            'shipping_province' => 'DI Yogyakarta',
            'shipping_city' => 'Sleman',
            'shipping_postal_code' => '55581',
            'shipping_courier' => 'JNE / SiCepat Reguler',
            'subtotal' => 100000,
            'shipping_cost' => 10000,
            'discount_amount' => 0,
            'total_amount' => 110000,
            'payment_status' => Order::PAYMENT_PAID,
            'fulfillment_status' => Order::FULFILL_AWAITING_PROCESSING,
        ]);

        // Jumping directly from awaiting_processing -> shipped must be rejected
        $this->actingAs($admin)->patch(route('admin.orders.fulfillment', $order), [
            'fulfillment_status' => Order::FULFILL_SHIPPED,
            'tracking_number' => 'RESI123',
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertEquals(Order::FULFILL_AWAITING_PROCESSING, $order->fresh()->fulfillment_status);

        // Sequential transitions: awaiting_processing -> processing -> shipped -> completed
        $this->actingAs($admin)->patch(route('admin.orders.fulfillment', $order), [
            'fulfillment_status' => Order::FULFILL_PROCESSING,
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertEquals(Order::FULFILL_PROCESSING, $order->fresh()->fulfillment_status);

        $this->actingAs($admin)->patch(route('admin.orders.fulfillment', $order), [
            'fulfillment_status' => Order::FULFILL_SHIPPED,
            'tracking_number' => 'RESI123',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertEquals(Order::FULFILL_SHIPPED, $order->fresh()->fulfillment_status);

        $this->actingAs($admin)->patch(route('admin.orders.fulfillment', $order), [
            'fulfillment_status' => Order::FULFILL_COMPLETED,
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertEquals(Order::FULFILL_COMPLETED, $order->fresh()->fulfillment_status);
    }

    public function test_initial_stock_on_product_and_variant_creation_binds_to_active_rack(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $category = Category::create(['name' => 'Dress Anak', 'slug' => 'dress-anak', 'is_active' => true]);
        $warehouse = Warehouse::create([
            'code' => 'TOKO-UTAMA',
            'name' => 'Toko Its Vow',
            'type' => 'store',
            'address' => 'Bakungan, Sleman',
            'is_active' => true,
        ]);
        $rack = WarehouseLocation::create([
            'warehouse_id' => $warehouse->id,
            'code' => 'RAK-A1',
            'name' => 'Rak Utama Depan',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'code' => 'PRD-RACK-01',
            'name' => 'Dress Katun Anak',
            'base_price' => 145000,
            'cost_price' => 90000,
            'is_active' => 1,
            'variants' => [
                [
                    'sku' => 'SKU-RACK-01',
                    'size' => 'M',
                    'color' => 'Cream',
                    'additional_price' => 0,
                    'initial_stock' => 7,
                    'min_stock_threshold' => 2,
                ],
            ],
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::where('code', 'PRD-RACK-01')->firstOrFail();
        $variant1 = ProductVariant::where('sku', 'SKU-RACK-01')->firstOrFail();

        $balance1 = InventoryBalance::where('product_variant_id', $variant1->id)->firstOrFail();
        $movement1 = StockMovement::where('product_variant_id', $variant1->id)->firstOrFail();

        $this->assertEquals($rack->id, $balance1->warehouse_location_id);
        $this->assertEquals($rack->id, $movement1->warehouse_location_id);

        $this->actingAs($admin)->post(route('admin.variants.store', $product), [
            'sku' => 'SKU-RACK-02',
            'size' => 'L',
            'color' => 'Sage',
            'additional_price' => 5000,
            'initial_stock' => 4,
            'min_stock_threshold' => 2,
        ])->assertRedirect();

        $variant2 = ProductVariant::where('sku', 'SKU-RACK-02')->firstOrFail();
        $balance2 = InventoryBalance::where('product_variant_id', $variant2->id)->firstOrFail();
        $movement2 = StockMovement::where('product_variant_id', $variant2->id)->firstOrFail();

        $this->assertEquals($rack->id, $balance2->warehouse_location_id);
        $this->assertEquals($rack->id, $movement2->warehouse_location_id);
    }

    public function test_admin_warehouse_search_filters_racks_and_shows_empty_state(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $warehouse = Warehouse::create([
            'code' => 'TOKO-UTAMA',
            'name' => 'Toko Its Vow',
            'type' => 'store',
            'address' => 'Bakungan, Sleman',
            'is_active' => true,
        ]);
        WarehouseLocation::create([
            'warehouse_id' => $warehouse->id,
            'code' => 'RAK-DRESS',
            'name' => 'Rak Dress Anak',
            'is_active' => true,
        ]);
        WarehouseLocation::create([
            'warehouse_id' => $warehouse->id,
            'code' => 'RAK-PIYAMA',
            'name' => 'Rak Piyama Anak',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.warehouses.index', ['q' => 'DRESS']));
        $response->assertStatus(200);
        $response->assertSee('RAK-DRESS');
        $response->assertDontSee('RAK-PIYAMA');

        $emptyResponse = $this->actingAs($admin)->get(route('admin.warehouses.index', ['q' => 'ZZZ-MISSING']));
        $emptyResponse->assertStatus(200);
        $emptyResponse->assertSee('Tidak ada rak yang cocok dengan pencarian');
    }

    public function test_layouts_render_bootstrap_confirm_modal_with_red_delete_action(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $customer = $this->createUser(['role' => 'customer']);
        $warehouse = Warehouse::create([
            'code' => 'TOKO-UTAMA',
            'name' => 'Toko Its Vow',
            'type' => 'store',
            'address' => 'Bakungan, Sleman',
            'is_active' => true,
        ]);
        WarehouseLocation::create([
            'warehouse_id' => $warehouse->id,
            'code' => 'RAK-TEST',
            'name' => 'Rak Uji Modal',
            'is_active' => true,
        ]);

        $cartRes = $this->actingAs($customer)->get(route('cart.index'))->assertStatus(200);
        $cartRes->assertSee('id="vowConfirmModal"', false);
        $cartRes->assertSee('Ya, Hapus');
        $cartRes->assertSee('Tidak');

        $rackRes = $this->actingAs($admin)->get(route('admin.warehouses.index'))->assertStatus(200);
        $rackRes->assertSee('id="vowConfirmModal"', false);
        $rackRes->assertSee('data-confirm-message=', false);
        $rackRes->assertDontSee('onsubmit="return confirm', false);
    }

    public function test_admin_can_manage_categories_and_cannot_delete_category_with_products(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $customer = $this->createUser(['role' => 'customer']);

        // 1. Customer forbidden
        $this->actingAs($customer)->get(route('admin.categories.index'))->assertStatus(403);
        $this->actingAs($customer)->post(route('admin.categories.store'), [
            'name' => 'Kategori Ilegal',
        ])->assertStatus(403);

        // 2. Admin creates new category and sees it in categories, product create form, and shop catalog
        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Aksesoris Anak',
            'description' => 'Topi, bandana, dan kaos kaki anak',
            'is_active' => 1,
        ])->assertRedirect()->assertSessionHas('success');

        $category = Category::where('name', 'Aksesoris Anak')->firstOrFail();
        $this->assertEquals('aksesoris-anak', $category->slug);
        $this->assertTrue($category->is_active);

        $this->actingAs($admin)->get(route('admin.categories.index'))
            ->assertStatus(200)
            ->assertSee('Aksesoris Anak')
            ->assertSee('aksesoris-anak');

        $this->actingAs($admin)->get(route('admin.products.create'))
            ->assertStatus(200)
            ->assertSee('Aksesoris Anak');

        $this->get(route('shop.index'))
            ->assertStatus(200)
            ->assertSee('Aksesoris Anak');

        // 3. Duplicate and empty name validation
        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Aksesoris Anak',
        ])->assertStatus(302)->assertSessionHasErrors('name');

        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => '   ',
        ])->assertStatus(302)->assertSessionHasErrors('name');

        // 4. Search categories
        $this->actingAs($admin)->get(route('admin.categories.index', ['q' => 'Aksesoris']))
            ->assertStatus(200)
            ->assertSee('Aksesoris Anak');

        $this->actingAs($admin)->get(route('admin.categories.index', ['q' => 'TIDAK-ADA']))
            ->assertStatus(200)
            ->assertSee('Tidak ada kategori yang cocok dengan pencarian');

        // 5. Update category name, description, and active flag
        $this->actingAs($admin)->patch(route('admin.categories.update', $category), [
            'name' => 'Aksesoris & Topi Anak',
            'description' => 'Koleksi aksesoris harian',
        ])->assertRedirect()->assertSessionHas('success');

        $category->refresh();
        $this->assertEquals('Aksesoris & Topi Anak', $category->name);
        $this->assertEquals('aksesoris-topi-anak', $category->slug);
        $this->assertFalse($category->is_active);

        // 6. Category with active OR soft-deleted product cannot be deleted (protect against FK cascade hard-delete)
        $product = Product::create([
            'category_id' => $category->id,
            'code' => 'PRD-CAT-01',
            'name' => 'Topi Bucket Linen',
            'slug' => 'topi-bucket-linen',
            'base_price' => 85000,
            'cost_price' => 45000,
            'is_active' => true,
        ]);

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $category))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        $product->delete(); // Soft delete product
        $this->assertSoftDeleted('products', ['id' => $product->id]);

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $category))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id]);

        // 7. Unused category can be deleted cleanly
        $unused = Category::create([
            'name' => 'Kategori Sementara',
            'slug' => 'kategori-sementara',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $unused))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('categories', ['id' => $unused->id]);
    }
}
