<?php

namespace Tests\Feature;

use App\Models\ApplicationSetting;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\InventoryBalance;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\StockOpnameItem;
use App\Models\StockOpnameSession;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class ComprehensiveAuditBlackBoxTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $customerA;
    protected User $customerB;
    protected Warehouse $store;
    protected WarehouseLocation $rackA;
    protected WarehouseLocation $rackEmpty;
    protected Category $category;
    protected Product $product;
    protected ProductVariant $variantInStock;
    protected ProductVariant $variantOutOfStock;
    protected ProductVariant $variantUnused;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin Its Vow',
            'email' => 'admin-audit@itsvow.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->customerA = User::factory()->create([
            'name' => 'Siti Amina',
            'email' => 'siti-audit@example.com',
            'phone' => '081234567890',
            'password' => Hash::make('Password123!'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->customerB = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi-audit@example.com',
            'phone' => '081298765432',
            'password' => Hash::make('Password123!'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->store = Warehouse::create([
            'code' => 'TOKO-01',
            'name' => 'Toko Pusat Its Vow',
            'type' => 'store',
            'is_active' => true,
        ]);

        $this->rackA = WarehouseLocation::create([
            'warehouse_id' => $this->store->id,
            'code' => 'RAK-A1',
            'name' => 'Rak Display Dress',
            'description' => 'Rak utama produk dress anak',
            'is_active' => true,
        ]);

        $this->rackEmpty = WarehouseLocation::create([
            'warehouse_id' => $this->store->id,
            'code' => 'RAK-Z9',
            'name' => 'Rak Kosong Baru',
            'description' => 'Rak tanpa stok',
            'is_active' => true,
        ]);

        $this->category = Category::create([
            'name' => 'Dress Anak',
            'slug' => 'dress-anak',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'category_id' => $this->category->id,
            'code' => 'IV-AUDIT-001',
            'name' => 'Linen Floral Sun Dress',
            'slug' => 'linen-floral-sun-dress',
            'base_price' => 150000,
            'cost_price' => 90000,
            'is_active' => true,
            'is_featured' => true,
        ]);

        $this->variantInStock = ProductVariant::create([
            'product_id' => $this->product->id,
            'sku' => 'IV-LFD-M-SAGE',
            'size' => 'M (3-4 Thn)',
            'color' => 'Sage',
            'additional_price' => 0,
            'physical_stock' => 0,
            'reserved_stock' => 0,
            'min_stock_threshold' => 5,
            'is_active' => true,
        ]);

        $this->variantOutOfStock = ProductVariant::create([
            'product_id' => $this->product->id,
            'sku' => 'IV-LFD-L-OATS',
            'size' => 'L (5-6 Thn)',
            'color' => 'Oats',
            'additional_price' => 10000,
            'physical_stock' => 0,
            'reserved_stock' => 0,
            'min_stock_threshold' => 5,
            'is_active' => true,
        ]);

        $this->variantUnused = ProductVariant::create([
            'product_id' => $this->product->id,
            'sku' => 'IV-LFD-S-CREAM',
            'size' => 'S (1-2 Thn)',
            'color' => 'Cream',
            'additional_price' => 0,
            'physical_stock' => 0,
            'reserved_stock' => 0,
            'min_stock_threshold' => 5,
            'is_active' => true,
        ]);

        app(InventoryService::class)->addStockIn(
            variant: $this->variantInStock,
            quantity: 10,
            warehouse: $this->store,
            location: $this->rackA,
            notes: 'Stok awal audit',
            user: $this->admin
        );

        ApplicationSetting::create(['key' => 'shipping_flat_reguler', 'value' => '20000', 'type' => 'integer', 'group' => 'shipping']);
        ApplicationSetting::create(['key' => 'shipping_flat_express', 'value' => '35000', 'type' => 'integer', 'group' => 'shipping']);
    }

    // =========================================================================
    // 1. CATALOG VALIDATION & DISPLAY
    // =========================================================================

    public function test_catalog_search_and_category_validation_and_empty_state(): void
    {
        $ok = $this->get(route('shop.index', ['q' => 'Floral', 'category' => 'dress-anak']));
        $ok->assertStatus(200)->assertSee('Linen Floral Sun Dress');

        // Empty search result message
        $empty = $this->get(route('shop.index', ['q' => 'ProdukTidakAdaXYZ']));
        $empty->assertStatus(200)->assertSee('Tidak ada produk yang ditemukan');

        // Keyword > 100 characters rejected
        $tooLong = $this->get(route('shop.index', ['q' => str_repeat('a', 101)]));
        $tooLong->assertSessionHasErrors('q');

        // Unknown category rejected
        $invalidCat = $this->get(route('shop.index', ['category' => 'kategori-palsu']));
        $invalidCat->assertSessionHasErrors('category');
    }

    public function test_product_detail_marks_zero_stock_variant_as_out_of_stock(): void
    {
        $response = $this->get(route('shop.show', $this->product->slug));
        $response->assertStatus(200);
        $response->assertSee('Linen Floral Sun Dress');
        $response->assertSee('Habis');
    }

    // =========================================================================
    // 2 & 3. REGISTRATION, LOGIN, COOLDOWN, FORGOT PASSWORD & PROFILE
    // =========================================================================

    public function test_registration_validates_inputs_and_hashes_password(): void
    {
        $bad = $this->post('/register', [
            'name' => str_repeat('N', 101),
            'email' => 'not-an-email',
            'phone' => '0812ABC',
            'password' => 'short',
            'password_confirmation' => 'short',
        ]);
        $bad->assertSessionHasErrors(['name', 'email', 'phone', 'password']);

        $good = $this->post('/register', [
            'name' => 'Rina Putri',
            'email' => 'rina-new@example.com',
            'phone' => '081355566677',
            'password' => 'PasswordAman123',
            'password_confirmation' => 'PasswordAman123',
        ]);
        $good->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'rina-new@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('PasswordAman123', $user->password));
        $this->assertNotEquals('PasswordAman123', $user->password);
    }

    public function test_login_requires_min_8_password_and_locks_out_after_3_failed_attempts(): void
    {
        // Password < 8 rejected by validation
        $short = $this->post('/login', [
            'email' => $this->customerA->email,
            'password' => '1234567',
        ]);
        $short->assertSessionHasErrors('password');

        // Clear any leftover limiter
        RateLimiter::clear('login|' . strtolower($this->customerA->email) . '|127.0.0.1');

        for ($i = 1; $i <= 3; $i++) {
            $resp = $this->post('/login', [
                'email' => $this->customerA->email,
                'password' => 'WrongPass123',
            ]);
            $resp->assertSessionHasErrors('email');
        }

        // 4th attempt hits 60s cooldown even with valid password
        $locked = $this->post('/login', [
            'email' => $this->customerA->email,
            'password' => 'Password123!',
        ]);
        $locked->assertSessionHasErrors('email');
        $this->assertGuest();

        RateLimiter::clear('login|' . strtolower($this->customerA->email) . '|127.0.0.1');
    }

    public function test_login_handles_non_bcrypt_password_gracefully_without_500(): void
    {
        \Illuminate\Support\Facades\DB::table('users')
            ->where('id', $this->customerB->id)
            ->update(['password' => 'plaintext_not_bcrypt']);

        $resp = $this->post('/login', [
            'email' => $this->customerB->email,
            'password' => 'plaintext_not_bcrypt',
        ]);

        $resp->assertStatus(302);
        $resp->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_forgot_password_rejects_unregistered_email(): void
    {
        $resp = $this->post(route('password.email'), [
            'email' => 'tidak-terdaftar@example.com',
        ]);
        $resp->assertSessionHasErrors('email');
    }

    public function test_customer_profile_view_update_and_validation(): void
    {
        // Guest redirected
        $this->get(route('profile.edit'))->assertRedirect(route('login'));

        // Bad validation
        $bad = $this->actingAs($this->customerA)->put(route('profile.update'), [
            'name' => '',
            'phone' => '0812-abc',
            'address_line' => str_repeat('J', 256),
        ]);
        $bad->assertSessionHasErrors(['name', 'phone', 'address_line']);

        // Valid update strictly affects Auth::user() only
        $good = $this->actingAs($this->customerA)->put(route('profile.update'), [
            'name' => 'Siti Amina Updated',
            'phone' => '081299988877',
            'address_line' => 'Jl. Melati Indah No. 12',
            'city' => 'Surabaya',
            'province' => 'Jawa Timur',
            'postal_code' => '60112',
        ]);
        $good->assertRedirect(route('profile.edit'));

        $this->customerA->refresh();
        $this->assertEquals('Siti Amina Updated', $this->customerA->name);
        $this->assertDatabaseHas('customer_addresses', [
            'user_id' => $this->customerA->id,
            'address_line' => 'Jl. Melati Indah No. 12',
            'postal_code' => '60112',
        ]);
        $this->assertDatabaseMissing('customer_addresses', [
            'user_id' => $this->customerB->id,
            'address_line' => 'Jl. Melati Indah No. 12',
        ]);
    }

    // =========================================================================
    // 4, 5 & 6. CART, CHECKOUT, CONCURRENCY, PAYMENT & ORDERS
    // =========================================================================

    public function test_cart_idor_protection_and_stock_validation(): void
    {
        // Cannot add zero-stock variant
        $oosResp = $this->actingAs($this->customerA)->post(route('cart.add'), [
            'variant_id' => $this->variantOutOfStock->id,
            'quantity' => 1,
        ]);
        $oosResp->assertSessionHas('error');

        // Customer A adds valid stock
        $this->actingAs($this->customerA)->post(route('cart.add'), [
            'variant_id' => $this->variantInStock->id,
            'quantity' => 2,
        ])->assertSessionHas('success');

        $cartItemA = CartItem::firstOrFail();

        // Customer B cannot update or remove Customer A's cart item
        $this->actingAs($this->customerB)
            ->patch(route('cart.update', $cartItemA->id), ['quantity' => 5])
            ->assertStatus(403);

        $this->actingAs($this->customerB)
            ->delete(route('cart.remove', $cartItemA->id))
            ->assertStatus(403);
    }

    public function test_two_customers_buying_last_stock_prevent_oversell(): void
    {
        // Reduce available stock to 1 unit
        app(InventoryService::class)->recordStockOut(
            variant: $this->variantInStock,
            quantity: 9,
            warehouse: $this->store,
            location: $this->rackA,
            notes: 'Sisakan 1 unit terakhir',
            user: $this->admin
        );
        $this->variantInStock->refresh();
        $this->assertEquals(1, $this->variantInStock->available_stock);

        // Customer A & Customer B both have qty 1 in cart
        $cartA = Cart::create(['user_id' => $this->customerA->id]);
        CartItem::create(['cart_id' => $cartA->id, 'product_variant_id' => $this->variantInStock->id, 'quantity' => 1]);

        $cartB = Cart::create(['user_id' => $this->customerB->id]);
        CartItem::create(['cart_id' => $cartB->id, 'product_variant_id' => $this->variantInStock->id, 'quantity' => 1]);

        $payloadA = [
            'customer_name' => $this->customerA->name,
            'customer_email' => $this->customerA->email,
            'customer_phone' => '081234567890',
            'shipping_address' => 'Jl. Anggrek No. 1',
            'shipping_province' => 'Jawa Timur',
            'shipping_city' => 'Surabaya',
            'shipping_postal_code' => '60111',
            'shipping_courier' => 'JNE / SiCepat Reguler (2-3 Hari)',
        ];

        $payloadB = [
            'customer_name' => $this->customerB->name,
            'customer_email' => $this->customerB->email,
            'customer_phone' => '081298765432',
            'shipping_address' => 'Jl. Mawar No. 2',
            'shipping_province' => 'DKI Jakarta',
            'shipping_city' => 'Jakarta Selatan',
            'shipping_postal_code' => '12110',
            'shipping_courier' => 'JNE / SiCepat Reguler (2-3 Hari)',
        ];

        // Customer A succeeds and reserves the last 1 unit
        $respA = $this->actingAs($this->customerA)->post(route('checkout.process'), $payloadA);
        $respA->assertRedirect();
        $this->assertDatabaseHas('orders', ['user_id' => $this->customerA->id]);

        // Customer B is rejected cleanly because available stock is now 0
        $respB = $this->actingAs($this->customerB)
            ->from(route('checkout.index'))
            ->post(route('checkout.process'), $payloadB);
        $respB->assertRedirect(route('checkout.index'));
        $respB->assertSessionHas('error');
        $this->assertDatabaseMissing('orders', ['user_id' => $this->customerB->id]);
    }

    public function test_tampered_webhook_gross_amount_and_expired_order_release_command(): void
    {
        $cart = Cart::create(['user_id' => $this->customerA->id]);
        CartItem::create(['cart_id' => $cart->id, 'product_variant_id' => $this->variantInStock->id, 'quantity' => 2]);

        $this->actingAs($this->customerA)->post(route('checkout.process'), [
            'customer_name' => $this->customerA->name,
            'customer_email' => $this->customerA->email,
            'customer_phone' => '081234567890',
            'shipping_address' => 'Jl. Melati No. 5',
            'shipping_province' => 'Jawa Timur',
            'shipping_city' => 'Surabaya',
            'shipping_postal_code' => '60111',
            'shipping_courier' => 'JNE / SiCepat Reguler (2-3 Hari)',
        ])->assertRedirect();

        $order = Order::where('user_id', $this->customerA->id)->firstOrFail();
        $this->assertEquals(320000, (int) $order->total_amount);

        // Opening payment page does NOT deduct physical stock
        $this->actingAs($this->customerA)->get(route('orders.payment', $order->id))->assertStatus(200);
        $this->variantInStock->refresh();
        $this->assertEquals(10, $this->variantInStock->physical_stock);
        $this->assertEquals(2, $this->variantInStock->reserved_stock);

        // Tampered gross_amount webhook with valid signature must be rejected (400)
        $serverKey = (string) config('services.midtrans.server_key', '');
        $tamperedAmount = '100.00';
        $sig = hash('sha512', $order->order_number . '200' . $tamperedAmount . $serverKey);

        $tamperResp = $this->postJson(route('webhook.midtrans'), [
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => $tamperedAmount,
            'signature_key' => $sig,
            'transaction_status' => 'settlement',
            'transaction_id' => 'MID-TAMPER-1',
            'payment_type' => 'bank_transfer',
        ]);
        $tamperResp->assertStatus(400);
        $order->refresh();
        $this->assertEquals(Order::PAYMENT_PENDING, $order->payment_status);

        // Customer B cannot view Customer A's order
        $this->actingAs($this->customerB)->get(route('orders.show', $order->id))->assertStatus(403);

        // Force reserved_until into the past and run scheduled release command
        $order->update(['reserved_until' => now()->subMinute()]);
        $this->artisan('orders:release-expired')->assertExitCode(0);

        $order->refresh();
        $this->variantInStock->refresh();
        $this->assertEquals(Order::PAYMENT_EXPIRED, $order->payment_status);
        $this->assertEquals(Order::FULFILL_CANCELLED, $order->fulfillment_status);
        $this->assertEquals(0, $this->variantInStock->reserved_stock);
        $this->assertEquals(10, $this->variantInStock->physical_stock);
    }

    // =========================================================================
    // 8, 9, 10, 11, 12, 13 & 14. ADMIN OPERATIONS & VALIDATIONS
    // =========================================================================

    public function test_admin_rack_crud_and_delete_protection_when_has_stock(): void
    {
        // Delete rack with stock is rejected
        $deny = $this->actingAs($this->admin)
            ->delete(route('admin.warehouses.locations.destroy', $this->rackA->id));
        $deny->assertSessionHas('error');
        $this->assertDatabaseHas('warehouse_locations', ['id' => $this->rackA->id]);

        // Update empty rack
        $upd = $this->actingAs($this->admin)
            ->patch(route('admin.warehouses.locations.update', $this->rackEmpty->id), [
                'code' => 'RAK-Z9',
                'name' => 'Rak Cadangan Baru',
                'description' => 'Rak siap pakai',
                'is_active' => 1,
            ]);
        $upd->assertSessionHas('success');
        $this->assertDatabaseHas('warehouse_locations', ['id' => $this->rackEmpty->id, 'name' => 'Rak Cadangan Baru']);

        // Delete empty rack succeeds
        $del = $this->actingAs($this->admin)
            ->delete(route('admin.warehouses.locations.destroy', $this->rackEmpty->id));
        $del->assertSessionHas('success');
        $this->assertDatabaseMissing('warehouse_locations', ['id' => $this->rackEmpty->id]);
    }

    public function test_admin_product_and_variant_delete_protection(): void
    {
        // Variant with stock/movements cannot be deleted
        $this->actingAs($this->admin)
            ->delete(route('admin.variants.destroy', $this->variantInStock->id))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('product_variants', ['id' => $this->variantInStock->id]);

        // Product with variants having stock/movements cannot be deleted
        $this->actingAs($this->admin)
            ->delete(route('admin.products.destroy', $this->product->id))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('products', ['id' => $this->product->id]);

        // Unused variant with zero stock & zero history CAN be soft-deleted
        $this->actingAs($this->admin)
            ->delete(route('admin.variants.destroy', $this->variantUnused->id))
            ->assertSessionHas('success');
        $this->assertSoftDeleted('product_variants', ['id' => $this->variantUnused->id]);

        // Duplicate SKU rejected
        $this->actingAs($this->admin)
            ->post(route('admin.variants.store', $this->product->id), [
                'sku' => 'IV-LFD-M-SAGE',
                'size' => 'XL',
                'color' => 'Navy',
                'additional_price' => 0,
            ])->assertSessionHasErrors('sku');
    }

    public function test_admin_stock_out_checks_selected_rack_balance(): void
    {
        // Put 3 units on a second rack; attempt to deduct 5 from rackEmpty -> must fail
        app(InventoryService::class)->addStockIn(
            variant: $this->variantInStock,
            quantity: 3,
            warehouse: $this->store,
            location: $this->rackEmpty,
            notes: 'Stok ke rak kedua',
            user: $this->admin
        );

        $fail = $this->actingAs($this->admin)->post(route('admin.inventory.stock_out.store'), [
            'product_variant_id' => $this->variantInStock->id,
            'warehouse_id' => $this->store->id,
            'warehouse_location_id' => $this->rackEmpty->id,
            'quantity' => 5,
            'notes' => 'Melebihi stok rak Z9',
        ]);
        $fail->assertSessionHas('error');

        // Deducting 2 from rackEmpty succeeds and leaves rackA untouched at 10
        $ok = $this->actingAs($this->admin)->post(route('admin.inventory.stock_out.store'), [
            'product_variant_id' => $this->variantInStock->id,
            'warehouse_id' => $this->store->id,
            'warehouse_location_id' => $this->rackEmpty->id,
            'quantity' => 2,
            'notes' => 'Koreksi rak Z9',
        ]);
        $ok->assertSessionHas('success');

        $balA = InventoryBalance::where('warehouse_location_id', $this->rackA->id)
            ->where('product_variant_id', $this->variantInStock->id)->firstOrFail();
        $balZ = InventoryBalance::where('warehouse_location_id', $this->rackEmpty->id)
            ->where('product_variant_id', $this->variantInStock->id)->firstOrFail();

        $this->assertEquals(10, $balA->physical_stock);
        $this->assertEquals(1, $balZ->physical_stock);
    }

    public function test_admin_stock_opname_requires_rack_integer_counts_and_adjustment_reason(): void
    {
        // Missing rack rejected
        $this->actingAs($this->admin)->post(route('admin.stock_opname.store'), [
            'warehouse_id' => $this->store->id,
            'session_date' => '2026-12-06',
            'title' => 'SO Tanpa Rak',
            'scope' => 'all',
        ])->assertSessionHasErrors('warehouse_location_id');

        // Create valid rack-scoped session
        $this->actingAs($this->admin)->post(route('admin.stock_opname.store'), [
            'warehouse_id' => $this->store->id,
            'warehouse_location_id' => $this->rackA->id,
            'session_date' => '2026-12-06',
            'title' => 'SO Rak A1 Desember',
            'scope' => 'all',
        ])->assertRedirect();

        $session = StockOpnameSession::where('title', 'SO Rak A1 Desember')->firstOrFail();
        $item = $session->items()->where('product_variant_id', $this->variantInStock->id)->firstOrFail();

        // Non-integer count rejected
        $this->actingAs($this->admin)->post(route('admin.stock_opname.save_counts', $session->id), [
            'items' => [
                $item->id => ['physical_count' => 'abc', 'notes' => 'Salah input'],
            ],
        ])->assertSessionHasErrors("items.{$item->id}.physical_count");

        // Negative integer rejected
        $this->actingAs($this->admin)->post(route('admin.stock_opname.save_counts', $session->id), [
            'items' => [
                $item->id => ['physical_count' => -2, 'notes' => 'Negatif'],
            ],
        ])->assertSessionHasErrors("items.{$item->id}.physical_count");

        // Save count = 8 (system 10 => -2 deficit, value -180000), complete, and adjust without reason rejected
        $this->actingAs($this->admin)->post(route('admin.stock_opname.save_counts', $session->id), [
            'items' => [
                $item->id => ['physical_count' => 8, 'notes' => '2 pcs rusak display'],
            ],
        ])->assertSessionHas('success');

        // Worksheet renders with counted items (regression: summary keys)
        $this->actingAs($this->admin)->get(route('admin.stock_opname.worksheet', $session->id))
            ->assertStatus(200)
            ->assertSee('IV-LFD-M-SAGE');

        $this->actingAs($this->admin)->post(route('admin.stock_opname.complete', $session->id))
            ->assertSessionHas('success');

        // Worksheet in "completed" state (adjustment panel) also renders
        $this->actingAs($this->admin)->get(route('admin.stock_opname.worksheet', $session->id))
            ->assertStatus(200);

        $this->actingAs($this->admin)->post(route('admin.stock_opname.adjust', $session->id), [
            'reason' => '',
        ])->assertSessionHasErrors('reason');

        $this->actingAs($this->admin)->post(route('admin.stock_opname.adjust', $session->id), [
            'reason' => 'Selisih fisik barang cacat di rak display',
        ])->assertSessionHas('success');

        $item->refresh();
        $this->variantInStock->refresh();
        $this->assertEquals(-2, $item->difference_units);
        $this->assertEquals(-180000, (int) $item->difference_value);
        $this->assertEquals(8, $this->variantInStock->physical_stock);
    }

    public function test_admin_order_fulfillment_blocks_unpaid_and_enforces_sequence(): void
    {
        $order = Order::create([
            'order_number' => 'ORD-AUDIT-999',
            'user_id' => $this->customerA->id,
            'warehouse_id' => $this->store->id,
            'customer_name' => $this->customerA->name,
            'customer_email' => $this->customerA->email,
            'customer_phone' => '081234567890',
            'shipping_address' => 'Jl. Kenanga 10',
            'shipping_province' => 'Jawa Timur',
            'shipping_city' => 'Surabaya',
            'shipping_postal_code' => '60111',
            'shipping_courier' => 'JNE Reguler',
            'subtotal' => 150000,
            'shipping_cost' => 20000,
            'total_amount' => 170000,
            'payment_status' => Order::PAYMENT_PENDING,
            'fulfillment_status' => Order::FULFILL_UNPAID,
        ]);

        // Reject advancing unpaid order to processing
        $this->actingAs($this->admin)
            ->patch(route('admin.orders.fulfillment', $order->id), [
                'fulfillment_status' => Order::FULFILL_PROCESSING,
                'shipping_cost' => 20000,
            ])->assertSessionHas('error');

        // Mark paid & awaiting processing
        $order->update([
            'payment_status' => Order::PAYMENT_PAID,
            'fulfillment_status' => Order::FULFILL_AWAITING_PROCESSING,
        ]);

        // Reject skipping straight from awaiting_processing to completed
        $this->actingAs($this->admin)
            ->patch(route('admin.orders.fulfillment', $order->id), [
                'fulfillment_status' => Order::FULFILL_COMPLETED,
            ])->assertSessionHas('error');

        // Reject negative shipping cost & >50 char tracking number
        $this->actingAs($this->admin)
            ->patch(route('admin.orders.fulfillment', $order->id), [
                'fulfillment_status' => Order::FULFILL_SHIPPED,
                'shipping_cost' => -100,
                'tracking_number' => str_repeat('R', 51),
            ])->assertSessionHasErrors(['shipping_cost', 'tracking_number']);

        // Valid transition processing -> shipped -> completed
        $this->actingAs($this->admin)
            ->patch(route('admin.orders.fulfillment', $order->id), [
                'fulfillment_status' => Order::FULFILL_PROCESSING,
                'shipping_cost' => 22000,
            ])->assertSessionHas('success');

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.fulfillment', $order->id), [
                'fulfillment_status' => Order::FULFILL_SHIPPED,
                'courier_name' => 'JNE',
                'tracking_number' => 'JNE1234567890',
                'shipping_cost' => 22000,
            ])->assertSessionHas('success');

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.fulfillment', $order->id), [
                'fulfillment_status' => Order::FULFILL_COMPLETED,
            ])->assertSessionHas('success');

        $order->refresh();
        $this->assertEquals(Order::FULFILL_COMPLETED, $order->fulfillment_status);
        $this->assertEquals(22000, (int) $order->shipping_cost);
    }

    public function test_admin_dashboard_velocity_and_reports_pdf_excel_validation(): void
    {
        // Dashboard renders real metrics
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertSee('Linen Floral Sun Dress');

        // Analytics rejects start_date > end_date
        $this->actingAs($this->admin)->get(route('admin.analytics.velocity', [
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-01',
        ]))->assertSessionHasErrors('end_date');

        // Reports reject invalid export format & end_date < start_date
        $this->actingAs($this->admin)->get(route('admin.reports.index', [
            'type' => 'current_stock',
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-01',
            'export' => 'csv',
        ]))->assertSessionHasErrors(['end_date', 'export']);

        // PDF export returns real %PDF-1.4 document for current_stock
        $pdfResp = $this->actingAs($this->admin)->get(route('admin.reports.index', [
            'type' => 'current_stock',
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->toDateString(),
            'export' => 'pdf',
        ]));
        $pdfResp->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-1.4', $pdfResp->getContent());

        // Excel export returns real XLSX ZIP archive (starts with PK)
        $xlsxResp = $this->actingAs($this->admin)->get(route('admin.reports.index', [
            'type' => 'stock_in',
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->toDateString(),
            'export' => 'excel',
        ]));
        $xlsxResp->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $xlsxResp->headers->get('content-type'));
        $xlsxContent = file_get_contents($xlsxResp->getFile()->getPathname());
        $this->assertStringStartsWith('PK', $xlsxContent);

        // Print view renders cleanly
        $this->actingAs($this->admin)->get(route('admin.reports.index', [
            'type' => 'current_stock',
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->toDateString(),
            'print' => 'true',
        ]))->assertStatus(200)->assertSee('Laporan Resmi Operasional')->assertSee('IV-LFD-M-SAGE');
    }

    public function test_official_logo_store_info_and_single_store_rack_workflows(): void
    {
        // Storefront renders official logo & client contact/address
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('logo-itsvow.png')
            ->assertSee('Sleman, Yogyakarta');

        $this->get(route('contact'))
            ->assertStatus(200)
            ->assertSee('Salsabilla')
            ->assertSee('+62 888-0270-6779')
            ->assertSee('Bakungan, Wedomartani, Ngemplak, Sleman');

        $this->get(route('about'))
            ->assertStatus(200)
            ->assertSee('Bakungan, Wedomartani, Ngemplak, Sleman');

        // Admin single-store rack page does not render multi-warehouse creation
        $this->actingAs($this->admin)->get(route('admin.warehouses.index'))
            ->assertStatus(200)
            ->assertSee($this->store->name)
            ->assertSee($this->rackA->code)
            ->assertDontSee('Tambah Lokasi Toko / Gudang');

        // Stock in works with only warehouse_location_id (no warehouse_id)
        $this->actingAs($this->admin)->post(route('admin.inventory.stock_in.store'), [
            'product_variant_id' => $this->variantInStock->id,
            'warehouse_location_id' => $this->rackA->id,
            'quantity' => 5,
            'notes' => 'Stok masuk langsung ke rak toko',
        ])->assertRedirect(route('admin.inventory.movements'));

        // Stock out works with only warehouse_location_id (no warehouse_id)
        $this->actingAs($this->admin)->post(route('admin.inventory.stock_out.store'), [
            'product_variant_id' => $this->variantInStock->id,
            'warehouse_location_id' => $this->rackA->id,
            'quantity' => 2,
            'notes' => 'Stok keluar langsung dari rak toko',
        ])->assertRedirect(route('admin.inventory.movements'));

        $this->variantInStock->refresh();
        $this->assertEquals(13, $this->variantInStock->physical_stock);

        // Stock opname creation works with only warehouse_location_id (no warehouse_id)
        $this->actingAs($this->admin)->post(route('admin.stock_opname.store'), [
            'warehouse_location_id' => $this->rackA->id,
            'session_date' => '2026-12-07',
            'title' => 'Opname Rak Tanpa Input Gudang',
            'scope' => 'all',
        ])->assertRedirect();

        $this->assertDatabaseHas('stock_opname_sessions', [
            'title' => 'Opname Rak Tanpa Input Gudang',
            'warehouse_id' => $this->store->id,
            'warehouse_location_id' => $this->rackA->id,
        ]);
    }

    public function test_deleted_cart_variant_does_not_crash_cart_or_checkout(): void
    {
        $cart = Cart::create(['user_id' => $this->customerA->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_variant_id' => $this->variantInStock->id,
            'quantity' => 1,
        ]);

        // Soft-delete the variant while it sits in the customer's cart
        $this->variantInStock->delete();

        $this->actingAs($this->customerA)
            ->get(route('cart.index'))
            ->assertStatus(200)
            ->assertSee('Keranjang');

        $this->actingAs($this->customerA)
            ->get(route('checkout.index'))
            ->assertRedirect(route('shop.index'));
    }

    public function test_payment_page_hides_sandbox_help_in_production_and_cancel_is_atomic(): void
    {
        $cart = Cart::create(['user_id' => $this->customerA->id]);
        CartItem::create(['cart_id' => $cart->id, 'product_variant_id' => $this->variantInStock->id, 'quantity' => 1]);

        $this->actingAs($this->customerA)->post(route('checkout.process'), [
            'customer_name' => $this->customerA->name,
            'customer_email' => $this->customerA->email,
            'customer_phone' => '081234567890',
            'shipping_address' => 'Jl. Kaliurang KM 9',
            'shipping_province' => 'DI Yogyakarta',
            'shipping_city' => 'Sleman',
            'shipping_postal_code' => '55584',
            'shipping_courier' => 'JNE / SiCepat Reguler (2-3 Hari)',
        ])->assertRedirect();

        $order = Order::where('user_id', $this->customerA->id)->latest('id')->firstOrFail();

        // In production mode, Sandbox Testing Help Box is hidden
        config(['services.midtrans.is_production' => true]);
        $this->actingAs($this->customerA)
            ->get(route('orders.payment', $order->id))
            ->assertStatus(200)
            ->assertDontSee('Petunjuk Pengujian Sandbox');

        // First cancel succeeds and releases reserved stock
        $this->actingAs($this->customerA)
            ->post(route('orders.cancel', $order->id))
            ->assertRedirect(route('orders.show', $order->id));

        $order->refresh();
        $this->variantInStock->refresh();
        $this->assertEquals(Order::PAYMENT_CANCELLED, $order->payment_status);
        $this->assertEquals(0, $this->variantInStock->reserved_stock);

        // Second cancel attempt is rejected cleanly without double-releasing
        $this->actingAs($this->customerA)
            ->post(route('orders.cancel', $order->id))
            ->assertSessionHas('error');
    }
}
