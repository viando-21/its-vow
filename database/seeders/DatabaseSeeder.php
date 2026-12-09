<?php

namespace Database\Seeders;

use App\Models\ApplicationSetting;
use App\Models\Category;
use App\Models\CustomerAddress;
use App\Models\InventoryBalance;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Shipment;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockMovement;
use App\Models\StockOpnameItem;
use App\Models\StockOpnameSession;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('DatabaseSeeder berisi akun demo dengan password default dan dilarang dijalankan di environment production. Gunakan php artisan make:admin.');
        }

        // 1. Users
        $admin = User::create([
            'name' => 'Admin It\'s Vow',
            'email' => 'admin@itsvow.com',
            'phone' => '081234567890',
            'role' => 'admin',
            'is_active' => true,
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $customer1 = User::create([
            'name' => 'Siti Rahma',
            'email' => 'siti@example.com',
            'phone' => '081398765432',
            'role' => 'customer',
            'is_active' => true,
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $customer2 = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081287654321',
            'role' => 'customer',
            'is_active' => true,
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        // 2. Customer Addresses
        CustomerAddress::create([
            'user_id' => $customer1->id,
            'recipient_name' => 'Siti Rahma',
            'phone_number' => '081398765432',
            'address_line' => 'Jl. Dharmahusada Indah No. 45',
            'province' => 'Jawa Timur',
            'city' => 'Surabaya',
            'district' => 'Mulyorejo',
            'postal_code' => '60115',
            'is_default' => true,
        ]);

        CustomerAddress::create([
            'user_id' => $customer2->id,
            'recipient_name' => 'Budi Santoso',
            'phone_number' => '081287654321',
            'address_line' => 'Apartemen Ciputra World Tower B No. 1205',
            'province' => 'Jawa Timur',
            'city' => 'Surabaya',
            'district' => 'Dukuh Pakis',
            'postal_code' => '60224',
            'is_default' => true,
        ]);

        // 3. Single Store & Storage Racks (Penyimpanan Rak di Toko)
        $warehouse1 = Warehouse::create([
            'code' => 'TOKO-UTAMA',
            'name' => 'Toko Its Vow',
            'type' => 'store',
            'address' => 'Bakungan, Wedomartani, Ngemplak, Sleman',
            'phone' => '+62 888-0270-6779',
            'is_active' => true,
        ]);

        $locA1 = WarehouseLocation::create([
            'warehouse_id' => $warehouse1->id,
            'code' => 'RAK-A1',
            'name' => 'Gantungan Dress & Blouse',
            'description' => 'Aisle A baris 1',
        ]);

        $locB1 = WarehouseLocation::create([
            'warehouse_id' => $warehouse1->id,
            'code' => 'RAK-B1',
            'name' => 'Rak Lipat Setelan Casual',
            'description' => 'Aisle B baris 1',
        ]);

        $locC1 = WarehouseLocation::create([
            'warehouse_id' => $warehouse1->id,
            'code' => 'BIN-01',
            'name' => 'Bin Piyama & Sleepwear',
            'description' => 'Kotak penyimpanan piyama',
        ]);

        // 4. Categories
        $categoriesData = [
            [
                'name' => 'Dress Anak',
                'slug' => 'dress-anak',
                'description' => 'Gaun anak perempuan elegan berbahan katun & linen lembut yang adem untuk segala suasana.',
            ],
            [
                'name' => 'Setelan Casual',
                'slug' => 'setelan-casual',
                'description' => 'Kombinasi atasan dan bawahan santai bernuansa earthy untuk kenyamanan bermain sehari-hari.',
            ],
            [
                'name' => 'Piyama & Sleepwear',
                'slug' => 'piyama-sleepwear',
                'description' => 'Baju tidur anak dengan serat katun organik hypoallergenic yang menyerap keringat dengan sempurna.',
            ],
            [
                'name' => 'Atasan & Blouse',
                'slug' => 'atasan-blouse',
                'description' => 'Koleksi kemeja dan blouse anak dengan aksen ruffle dan bordir manis khas It\'s Vow.',
            ],
            [
                'name' => 'Outer & Cardigan',
                'slug' => 'outer-cardigan',
                'description' => 'Rajutan lembut pelindung angin dan pendingin ruangan yang modis dan menghangatkan.',
            ],
        ];

        $categories = [];
        foreach ($categoriesData as $c) {
            $categories[$c['slug']] = Category::create($c);
        }

        // 5. Products & Variants Data
        $productsData = [
            [
                'category_slug' => 'dress-anak',
                'code' => 'IV-DRS-001',
                'image' => 'images/products/dress-floral-linen.svg',
                'name' => 'Aura Floral Linen Dress',
                'description' => 'Dress anak perempuan dengan motif floral vintage yang anggun. Terbuat dari perpaduan premium linen dan katun combed 100% yang sangat breathable dan ramah di kulit sensitif si kecil.',
                'material_care' => 'Bahan: 70% French Linen, 30% Organic Combed Cotton. Cuci dengan putaran lembut pada air dingin, hindari pemutih klorin, jemur di tempat teduh.',
                'base_price' => 169000,
                'cost_price' => 85000,
                'is_featured' => true,
                'is_new_arrival' => true,
                'is_best_seller' => true,
                'variants' => [
                    ['size' => 'S (1-2 thn)', 'color' => 'Dusty Pink', 'code' => '#E8B4B8', 'sku' => 'IV-DRS-001-S-PNK', 'stock' => 18, 'location' => $locA1],
                    ['size' => 'M (3-4 thn)', 'color' => 'Dusty Pink', 'code' => '#E8B4B8', 'sku' => 'IV-DRS-001-M-PNK', 'stock' => 22, 'location' => $locA1],
                    ['size' => 'L (5-6 thn)', 'color' => 'Dusty Pink', 'code' => '#E8B4B8', 'sku' => 'IV-DRS-001-L-PNK', 'stock' => 15, 'location' => $locA1],
                    ['size' => 'S (1-2 thn)', 'color' => 'Sage Green', 'code' => '#8EAC90', 'sku' => 'IV-DRS-001-S-SGE', 'stock' => 14, 'location' => $locA1],
                    ['size' => 'M (3-4 thn)', 'color' => 'Sage Green', 'code' => '#8EAC90', 'sku' => 'IV-DRS-001-M-SGE', 'stock' => 20, 'location' => $locA1],
                    ['size' => 'L (5-6 thn)', 'color' => 'Sage Green', 'code' => '#8EAC90', 'sku' => 'IV-DRS-001-L-SGE', 'stock' => 12, 'location' => $locA1],
                ],
            ],
            [
                'category_slug' => 'setelan-casual',
                'code' => 'IV-SET-001',
                'image' => 'images/products/setelan-waffle-knit.svg',
                'name' => 'Milo Waffle Knit Set',
                'description' => 'Setelan santai dua potong dengan tekstur rajut waffle yang elastis dan ringan. Desain unisex minimalis dengan potongan santai untuk aktivitas outdoor dan bermain.',
                'material_care' => 'Bahan: Premium Cotton Waffle. Dapat dicuci mesin suhu normal, setrika suhu sedang.',
                'base_price' => 189000,
                'cost_price' => 95000,
                'is_featured' => true,
                'is_new_arrival' => true,
                'is_best_seller' => true,
                'variants' => [
                    ['size' => 'S (1-2 thn)', 'color' => 'Warm Beige', 'code' => '#EDE4D8', 'sku' => 'IV-SET-001-S-BGE', 'stock' => 25, 'location' => $locB1],
                    ['size' => 'M (3-4 thn)', 'color' => 'Warm Beige', 'code' => '#EDE4D8', 'sku' => 'IV-SET-001-M-BGE', 'stock' => 28, 'location' => $locB1],
                    ['size' => 'L (5-6 thn)', 'color' => 'Warm Beige', 'code' => '#EDE4D8', 'sku' => 'IV-SET-001-L-BGE', 'stock' => 16, 'location' => $locB1],
                    ['size' => 'S (1-2 thn)', 'color' => 'Terracotta', 'code' => '#D38B78', 'sku' => 'IV-SET-001-S-TER', 'stock' => 12, 'location' => $locB1],
                    ['size' => 'M (3-4 thn)', 'color' => 'Terracotta', 'code' => '#D38B78', 'sku' => 'IV-SET-001-M-TER', 'stock' => 3, 'location' => $locB1], // Low stock sample!
                ],
            ],
            [
                'category_slug' => 'piyama-sleepwear',
                'code' => 'IV-PYM-001',
                'image' => 'images/products/piyama-organic-cotton.svg',
                'name' => 'Luna Organic Cotton Pajamas',
                'description' => 'Piyama lengan panjang dan celana panjang berbahan 100% katun organik bersertifikasi OEKO-TEX. Sangat aman dan nyaman menemani tidur lelap anak tanpa risiko iritasi.',
                'material_care' => 'Bahan: 100% Organic Bamboo Cotton. Cuci terpisah pada pencucian pertama.',
                'base_price' => 149000,
                'cost_price' => 72000,
                'is_featured' => true,
                'is_new_arrival' => false,
                'is_best_seller' => true,
                'variants' => [
                    ['size' => 'S (1-2 thn)', 'color' => 'Off White', 'code' => '#F8F3ED', 'sku' => 'IV-PYM-001-S-WHT', 'stock' => 20, 'location' => $locC1],
                    ['size' => 'M (3-4 thn)', 'color' => 'Off White', 'code' => '#F8F3ED', 'sku' => 'IV-PYM-001-M-WHT', 'stock' => 24, 'location' => $locC1],
                    ['size' => 'L (5-6 thn)', 'color' => 'Off White', 'code' => '#F8F3ED', 'sku' => 'IV-PYM-001-L-WHT', 'stock' => 18, 'location' => $locC1],
                    ['size' => 'S (1-2 thn)', 'color' => 'Sage Green', 'code' => '#8EAC90', 'sku' => 'IV-PYM-001-S-SGE', 'stock' => 15, 'location' => $locC1],
                    ['size' => 'M (3-4 thn)', 'color' => 'Sage Green', 'code' => '#8EAC90', 'sku' => 'IV-PYM-001-M-SGE', 'stock' => 19, 'location' => $locC1],
                ],
            ],
            [
                'category_slug' => 'atasan-blouse',
                'code' => 'IV-TOP-001',
                'image' => 'images/products/ruffle-blouse.svg',
                'name' => 'Sage Breeze Ruffle Blouse',
                'description' => 'Blouse anak manis beraksen ruffle di pundak dan kancing kayu alami di bagian belakang. Cocok dipadukan dengan celana pendek maupun rok anak.',
                'material_care' => 'Bahan: 100% Rayon Cotton Twill. Sangat adem dan jatuh di badan.',
                'base_price' => 129000,
                'cost_price' => 60000,
                'is_featured' => false,
                'is_new_arrival' => true,
                'is_best_seller' => false,
                'variants' => [
                    ['size' => 'S (1-2 thn)', 'color' => 'Sage Green', 'code' => '#8EAC90', 'sku' => 'IV-TOP-001-S-SGE', 'stock' => 16, 'location' => $locA1],
                    ['size' => 'M (3-4 thn)', 'color' => 'Sage Green', 'code' => '#8EAC90', 'sku' => 'IV-TOP-001-M-SGE', 'stock' => 14, 'location' => $locA1],
                    ['size' => 'L (5-6 thn)', 'color' => 'Dusty Pink', 'code' => '#E8B4B8', 'sku' => 'IV-TOP-001-L-PNK', 'stock' => 10, 'location' => $locA1],
                ],
            ],
            [
                'category_slug' => 'outer-cardigan',
                'code' => 'IV-OUT-001',
                'image' => 'images/products/knit-cardigan.svg',
                'name' => 'Cozy Cloud Knit Cardigan',
                'description' => 'Cardigan rajut halus yang lembut dan tidak gatal. Menjaga anak tetap hangat dengan sentuhan siluet modern dan kancing batok kelapa estetik.',
                'material_care' => 'Bahan: Ultra-soft Cotton Acrylic Yarn. Jemur mendatar untuk menjaga bentuk rajutan.',
                'base_price' => 199000,
                'cost_price' => 105000,
                'is_featured' => true,
                'is_new_arrival' => true,
                'is_best_seller' => false,
                'variants' => [
                    ['size' => 'S (1-2 thn)', 'color' => 'Warm Beige', 'code' => '#EDE4D8', 'sku' => 'IV-OUT-001-S-BGE', 'stock' => 12, 'location' => $locB1],
                    ['size' => 'M (3-4 thn)', 'color' => 'Warm Beige', 'code' => '#EDE4D8', 'sku' => 'IV-OUT-001-M-BGE', 'stock' => 15, 'location' => $locB1],
                    ['size' => 'L (5-6 thn)', 'color' => 'Dusty Pink', 'code' => '#E8B4B8', 'sku' => 'IV-OUT-001-L-PNK', 'stock' => 8, 'location' => $locB1],
                ],
            ],
            [
                'category_slug' => 'dress-anak',
                'code' => 'IV-DRS-002',
                'image' => 'images/products/tiered-sun-dress.svg',
                'name' => 'Boho Tiered Sun Dress',
                'description' => 'Dress bertingkat gaya Bohemian dengan kerut lembut di dada dan tali pita pundak yang dapat disesuaikan. Pilihan sempurna untuk pesta ulang tahun dan liburan pantai.',
                'material_care' => 'Bahan: Premium Cotton Poplin 100%. Setrika dengan uap untuk hasil maksimal.',
                'base_price' => 179000,
                'cost_price' => 88000,
                'is_featured' => false,
                'is_new_arrival' => true,
                'is_best_seller' => true,
                'variants' => [
                    ['size' => 'S (1-2 thn)', 'color' => 'Warm Beige', 'code' => '#EDE4D8', 'sku' => 'IV-DRS-002-S-BGE', 'stock' => 14, 'location' => $locA1],
                    ['size' => 'M (3-4 thn)', 'color' => 'Warm Beige', 'code' => '#EDE4D8', 'sku' => 'IV-DRS-002-M-BGE', 'stock' => 17, 'location' => $locA1],
                    ['size' => 'L (5-6 thn)', 'color' => 'Warm Beige', 'code' => '#EDE4D8', 'sku' => 'IV-DRS-002-L-BGE', 'stock' => 9, 'location' => $locA1],
                ],
            ],
        ];

        $createdVariants = [];

        foreach ($productsData as $pData) {
            $category = $categories[$pData['category_slug']];
            $product = Product::create([
                'category_id' => $category->id,
                'code' => $pData['code'],
                'name' => $pData['name'],
                'slug' => Str::slug($pData['name']),
                'description' => $pData['description'],
                'material_care' => $pData['material_care'],
                'base_price' => $pData['base_price'],
                'cost_price' => $pData['cost_price'],
                'is_active' => true,
                'is_featured' => $pData['is_featured'],
                'is_new_arrival' => $pData['is_new_arrival'],
                'is_best_seller' => $pData['is_best_seller'],
            ]);

            if (!empty($pData['image'])) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $pData['image'],
                    'is_primary' => true,
                    'sort_order' => 0,
                ]);
            }

            foreach ($pData['variants'] as $v) {
                $variant = ProductVariant::create([
                    'product_id' => $product->id,
                    'sku' => $v['sku'],
                    'size' => $v['size'],
                    'color' => $v['color'],
                    'color_code' => $v['code'],
                    'additional_price' => 0,
                    'physical_stock' => $v['stock'],
                    'reserved_stock' => 0,
                    'min_stock_threshold' => 5,
                    'is_active' => true,
                ]);

                $createdVariants[$v['sku']] = $variant;

                // Inventory Balance
                InventoryBalance::create([
                    'product_variant_id' => $variant->id,
                    'warehouse_id' => $warehouse1->id,
                    'warehouse_location_id' => $v['location']->id,
                    'physical_stock' => $v['stock'],
                    'reserved_stock' => 0,
                ]);

                // Initial Movement Audit Log
                StockMovement::create([
                    'movement_number' => 'SM-INIT-' . strtoupper(Str::random(6)),
                    'type' => StockMovement::TYPE_INITIAL,
                    'product_variant_id' => $variant->id,
                    'warehouse_id' => $warehouse1->id,
                    'warehouse_location_id' => $v['location']->id,
                    'quantity' => $v['stock'],
                    'stock_before' => 0,
                    'stock_after' => $v['stock'],
                    'cost_price_at_moment' => $product->cost_price,
                    'user_id' => $admin->id,
                    'notes' => "Stok awal SKU {$variant->sku} pada pembukaan sistem",
                    'created_at' => Carbon::now()->subDays(15),
                ]);
            }
        }

        // 6. Seed Realistic Historical Orders
        // Order 1: Completed Order (Siti Rahma)
        $v1 = $createdVariants['IV-DRS-001-S-PNK'];
        $v2 = $createdVariants['IV-SET-001-M-BGE'];

        $order1 = Order::create([
            'order_number' => 'VOW-20261005-001',
            'user_id' => $customer1->id,
            'warehouse_id' => $warehouse1->id,
            'customer_name' => 'Siti Rahma',
            'customer_email' => 'siti@example.com',
            'customer_phone' => '081398765432',
            'shipping_address' => 'Jl. Dharmahusada Indah No. 45',
            'shipping_province' => 'Jawa Timur',
            'shipping_city' => 'Surabaya',
            'shipping_district' => 'Mulyorejo',
            'shipping_postal_code' => '60115',
            'shipping_courier' => 'JNE / SiCepat Reguler (2-3 Hari)',
            'subtotal' => (169000 * 2) + 189000, // 527000
            'shipping_cost' => 20000,
            'discount_amount' => 0,
            'total_amount' => 547000,
            'payment_status' => Order::PAYMENT_PAID,
            'fulfillment_status' => Order::FULFILL_COMPLETED,
            'order_notes' => 'Tolong bungkus yang rapi ya kak, untuk kado ultah.',
            'is_stock_deducted' => true,
            'is_reservation_released' => true,
            'paid_at' => Carbon::now()->subDays(10),
            'created_at' => Carbon::now()->subDays(10),
        ]);

        OrderItem::create([
            'order_id' => $order1->id,
            'product_variant_id' => $v1->id,
            'product_name' => $v1->product->name,
            'sku' => $v1->sku,
            'size' => $v1->size,
            'color' => $v1->color,
            'cost_price' => $v1->cost_price,
            'unit_price' => $v1->price,
            'quantity' => 2,
            'subtotal' => 338000,
        ]);

        OrderItem::create([
            'order_id' => $order1->id,
            'product_variant_id' => $v2->id,
            'product_name' => $v2->product->name,
            'sku' => $v2->sku,
            'size' => $v2->size,
            'color' => $v2->color,
            'cost_price' => $v2->cost_price,
            'unit_price' => $v2->price,
            'quantity' => 1,
            'subtotal' => 189000,
        ]);

        Payment::create([
            'order_id' => $order1->id,
            'midtrans_snap_token' => 'mock-snap-token-001',
            'midtrans_transaction_id' => 'TRX-MID-001-SETTLED',
            'payment_type' => 'bank_transfer',
            'bank' => 'bca',
            'va_number' => '1234567890123456',
            'gross_amount' => 547000,
            'transaction_time' => Carbon::now()->subDays(10),
            'settlement_time' => Carbon::now()->subDays(10)->addMinutes(12),
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'status_code' => '200',
            'status_message' => 'Success, transaction is found',
        ]);

        Shipment::create([
            'order_id' => $order1->id,
            'courier_name' => 'SiCepat Reguler',
            'tracking_number' => '00298374821',
            'status' => 'delivered',
            'shipped_at' => Carbon::now()->subDays(9),
            'delivered_at' => Carbon::now()->subDays(7),
        ]);

        OrderStatusHistory::create([
            'order_id' => $order1->id,
            'user_id' => $customer1->id,
            'previous_payment_status' => 'pending',
            'new_payment_status' => 'paid',
            'previous_fulfillment_status' => 'unpaid',
            'new_fulfillment_status' => 'awaiting_processing',
            'comment' => 'Pembayaran berhasil diverifikasi via BCA Virtual Account',
            'created_at' => Carbon::now()->subDays(10),
        ]);

        // Order 2: Shipped Order (Budi Santoso)
        $v3 = $createdVariants['IV-PYM-001-M-WHT'];
        $order2 = Order::create([
            'order_number' => 'VOW-20261012-002',
            'user_id' => $customer2->id,
            'warehouse_id' => $warehouse1->id,
            'customer_name' => 'Budi Santoso',
            'customer_email' => 'budi@example.com',
            'customer_phone' => '081287654321',
            'shipping_address' => 'Apartemen Ciputra World Tower B No. 1205',
            'shipping_province' => 'Jawa Timur',
            'shipping_city' => 'Surabaya',
            'shipping_district' => 'Dukuh Pakis',
            'shipping_postal_code' => '60224',
            'shipping_courier' => 'SiCepat BEST / JNE YES (1 Hari)',
            'subtotal' => 149000 * 3, // 447000
            'shipping_cost' => 35000,
            'discount_amount' => 0,
            'total_amount' => 482000,
            'payment_status' => Order::PAYMENT_PAID,
            'fulfillment_status' => Order::FULFILL_SHIPPED,
            'is_stock_deducted' => true,
            'is_reservation_released' => true,
            'paid_at' => Carbon::now()->subDays(2),
            'created_at' => Carbon::now()->subDays(2),
        ]);

        OrderItem::create([
            'order_id' => $order2->id,
            'product_variant_id' => $v3->id,
            'product_name' => $v3->product->name,
            'sku' => $v3->sku,
            'size' => $v3->size,
            'color' => $v3->color,
            'cost_price' => $v3->cost_price,
            'unit_price' => $v3->price,
            'quantity' => 3,
            'subtotal' => 447000,
        ]);

        Payment::create([
            'order_id' => $order2->id,
            'midtrans_snap_token' => 'mock-snap-token-002',
            'midtrans_transaction_id' => 'TRX-MID-002-QRIS',
            'payment_type' => 'qris',
            'gross_amount' => 482000,
            'transaction_time' => Carbon::now()->subDays(2),
            'settlement_time' => Carbon::now()->subDays(2)->addMinutes(5),
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'status_code' => '200',
            'status_message' => 'Success, transaction is found',
        ]);

        Shipment::create([
            'order_id' => $order2->id,
            'courier_name' => 'JNE YES',
            'tracking_number' => 'JNE0982347192',
            'status' => 'in_transit',
            'shipped_at' => Carbon::now()->subDay(),
        ]);

        // Order 3: Active Pending Payment Order (To showcase stock reservation in action!)
        $v4 = $createdVariants['IV-SET-001-M-TER'];
        $order3 = Order::create([
            'order_number' => 'VOW-20261015-003',
            'user_id' => $customer1->id,
            'warehouse_id' => $warehouse1->id,
            'customer_name' => 'Siti Rahma',
            'customer_email' => 'siti@example.com',
            'customer_phone' => '081398765432',
            'shipping_address' => 'Jl. Dharmahusada Indah No. 45',
            'shipping_province' => 'Jawa Timur',
            'shipping_city' => 'Surabaya',
            'shipping_district' => 'Mulyorejo',
            'shipping_postal_code' => '60115',
            'shipping_courier' => 'JNE / SiCepat Reguler (2-3 Hari)',
            'subtotal' => 189000,
            'shipping_cost' => 20000,
            'discount_amount' => 0,
            'total_amount' => 209000,
            'payment_status' => Order::PAYMENT_PENDING,
            'fulfillment_status' => Order::FULFILL_UNPAID,
            'reserved_until' => Carbon::now()->addMinutes(55),
            'is_stock_deducted' => false,
            'is_reservation_released' => false,
            'created_at' => Carbon::now()->subMinutes(5),
        ]);

        OrderItem::create([
            'order_id' => $order3->id,
            'product_variant_id' => $v4->id,
            'product_name' => $v4->product->name,
            'sku' => $v4->sku,
            'size' => $v4->size,
            'color' => $v4->color,
            'cost_price' => $v4->cost_price,
            'unit_price' => $v4->price,
            'quantity' => 1,
            'subtotal' => 189000,
        ]);

        // Apply active reservation to $v4
        $v4->increment('reserved_stock', 1);

        Payment::create([
            'order_id' => $order3->id,
            'midtrans_snap_token' => 'mock-snap-token-003',
            'gross_amount' => 209000,
            'transaction_status' => 'pending',
        ]);

        // 7. Seed Past Stock Opname Session (Adjusted)
        $soSession = StockOpnameSession::create([
            'session_number' => 'SO-202610-001',
            'warehouse_id' => $warehouse1->id,
            'warehouse_location_id' => $locA1->id,
            'session_date' => Carbon::now()->subDays(5),
            'status' => StockOpnameSession::STATUS_ADJUSTED,
            'title' => 'Stock Opname Bulanan Oktober 2026 - Gudang Utama',
            'notes' => 'Pemeriksaan rutin berkala seluruh persediaan pakaian anak di Gudang Pusat.',
            'created_by' => $admin->id,
            'completed_by' => $admin->id,
            'completed_at' => Carbon::now()->subDays(5)->addHours(4),
            'adjusted_by' => $admin->id,
            'adjusted_at' => Carbon::now()->subDays(5)->addHours(5),
        ]);

        $soAdjustment = StockAdjustment::create([
            'adjustment_number' => 'ADJ-202610-001',
            'stock_opname_session_id' => $soSession->id,
            'warehouse_id' => $warehouse1->id,
            'adjustment_date' => Carbon::now()->subDays(5)->toDateString(),
            'reason' => 'Penyesuaian hasil temuan fisik stock opname bulanan: selisih sample dan salah letak rak.',
            'approved_by' => $admin->id,
            'total_variance_units' => 1, // net (+2 and -1)
            'total_variance_value' => (2 * 85000) - (1 * 95000), // 170000 - 95000 = 75000
        ]);

        $allVars = ProductVariant::take(6)->get();
        foreach ($allVars as $idx => $var) {
            $sysStock = $var->physical_stock;

            // Introduce 1 surplus and 1 deficit for demonstration
            if ($idx === 0) {
                $physicalCount = $sysStock + 2; // Surplus +2
                $diff = 2;
            } elseif ($idx === 1) {
                $physicalCount = $sysStock - 1; // Deficit -1
                $diff = -1;
            } else {
                $physicalCount = $sysStock; // Match 0
                $diff = 0;
            }

            $diffVal = $diff * (float) $var->cost_price;

            StockOpnameItem::create([
                'stock_opname_session_id' => $soSession->id,
                'product_variant_id' => $var->id,
                'warehouse_location_id' => $locA1->id,
                'system_stock' => $sysStock,
                'physical_count' => $physicalCount,
                'difference_units' => $diff,
                'cost_price' => $var->cost_price,
                'difference_value' => $diffVal,
                'notes' => $diff !== 0 ? 'Diverifikasi oleh tim audit gudang' : 'Stok fisik sesuai sistem',
                'is_adjusted' => true,
            ]);

            if ($diff !== 0) {
                StockAdjustmentItem::create([
                    'stock_adjustment_id' => $soAdjustment->id,
                    'product_variant_id' => $var->id,
                    'warehouse_id' => $warehouse1->id,
                    'warehouse_location_id' => $locA1->id,
                    'stock_before' => $sysStock,
                    'stock_after' => $physicalCount,
                    'difference' => $diff,
                    'cost_price' => $var->cost_price,
                    'variance_value' => $diffVal,
                    'notes' => 'Koreksi stock opname sesi #SO-202610-001',
                ]);
            }
        }
        $soSession->recalculateSummary();

        // 8. Seed New In-Progress Stock Opname Session (Ready for user to interactively test in worksheet!)
        $soSessionActive = StockOpnameSession::create([
            'session_number' => 'SO-202610-002',
            'warehouse_id' => $warehouse1->id,
            'warehouse_location_id' => $locA1->id,
            'session_date' => Carbon::now()->toDateString(),
            'status' => StockOpnameSession::STATUS_IN_PROGRESS,
            'title' => 'Stock Opname Aisle A & B - Kategori Dress & Setelan',
            'notes' => 'Pemeriksaan lanjutan rak Aisle A1 dan B1 untuk persiapan promo akhir pekan.',
            'created_by' => $admin->id,
        ]);

        foreach (ProductVariant::all() as $v) {
            StockOpnameItem::create([
                'stock_opname_session_id' => $soSessionActive->id,
                'product_variant_id' => $v->id,
                'warehouse_location_id' => $locA1->id,
                'system_stock' => $v->physical_stock,
                'physical_count' => null, // Waiting for worksheet count!
                'difference_units' => 0,
                'cost_price' => $v->cost_price,
                'difference_value' => 0.00,
                'notes' => null,
                'is_adjusted' => false,
            ]);
        }
        $soSessionActive->recalculateSummary();

        // 9. Application Settings
        ApplicationSetting::set('store_name', 'Its Vow', 'general', 'Nama Brand Toko');
        ApplicationSetting::set('store_phone', '+62 888-0270-6779', 'general', 'Nomor Customer Care');
        ApplicationSetting::set('store_email', 'hello@itsvow.com', 'general', 'Email Resmi');
        ApplicationSetting::set('store_address', 'Bakungan, Wedomartani, Ngemplak, Sleman', 'general', 'Alamat Toko');
        ApplicationSetting::set('shipping_flat_reguler', '20000', 'shipping', 'Tarif Flat Reguler');
        ApplicationSetting::set('shipping_flat_express', '35000', 'shipping', 'Tarif Flat Express');
    }
}
