<?php

namespace App\Http\Controllers;

use App\Models\ApplicationSetting;
use App\Models\Cart;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Warehouse;
use App\Notifications\OrderPlacedNotification;
use App\Services\InventoryService;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected MidtransService $midtransService
    ) {}

    protected function getCart(Request $request): ?Cart
    {
        if (Auth::check()) {
            return Cart::where('user_id', Auth::id())->first();
        }
        return Cart::where('session_id', $request->session()->getId())->first();
    }

    public function index(Request $request)
    {
        $cart = $this->getCart($request);

        if (!$cart || $cart->items->isEmpty()) {
            return redirect()->route('shop.index')
                ->with('info', 'Keranjang belanja Anda masih kosong. Silakan pilih produk terlebih dahulu.');
        }

        $cart->load(['items.productVariant.product']);

        // Check stock availability and validity for all items before loading checkout
        foreach ($cart->items as $item) {
            $variant = $item->productVariant;
            if (
                (int) $item->quantity < 1
                || !$variant
                || !$variant->is_active
                || !$variant->product
                || $variant->product->trashed()
                || !$variant->product->is_active
                || $variant->available_stock < $item->quantity
            ) {
                $itemLabel = ($variant && $variant->product)
                    ? "{$variant->product->name} ({$variant->size}/{$variant->color})"
                    : 'Produk yang dipilih';
                $available = $variant ? $variant->available_stock : 0;

                return redirect()->route('cart.index')
                    ->with('error', "Item {$itemLabel} tidak tersedia atau stok tidak mencukupi (tersisa {$available}). Mohon periksa kembali keranjang belanja.");
            }
        }

        /** @var User|null $user */
        $user = Auth::user();
        $defaultAddress = $user ? $user->addresses()->where('is_default', true)->first() ?? $user->addresses()->latest()->first() : null;

        $regulerCost = (int) ApplicationSetting::get('shipping_flat_reguler', 20000);
        $expressCost = (int) ApplicationSetting::get('shipping_flat_express', 35000);

        // Controlled shipping rate options
        $shippingOptions = [
            [
                'code' => 'reguler',
                'name' => 'JNE / SiCepat Reguler (2-3 Hari)',
                'cost' => $regulerCost,
            ],
            [
                'code' => 'express',
                'name' => 'SiCepat BEST / JNE YES (1 Hari)',
                'cost' => $expressCost,
            ],
        ];

        return view('shop.checkout', compact('cart', 'user', 'defaultAddress', 'shippingOptions'));
    }

    public function process(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu untuk melanjutkan checkout.');
        }

        $cart = $this->getCart($request);

        if (!$cart || $cart->items->isEmpty()) {
            return redirect()->route('shop.index')->with('error', 'Keranjang belanja Anda kosong.');
        }

        $regulerCost = (int) ApplicationSetting::get('shipping_flat_reguler', 20000);
        $expressCost = (int) ApplicationSetting::get('shipping_flat_express', 35000);

        $shippingCosts = [
            'JNE / SiCepat Reguler (2-3 Hari)' => $regulerCost,
            'SiCepat BEST / JNE YES (1 Hari)' => $expressCost,
        ];

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'regex:/^[0-9]+$/', 'min:8', 'max:20'],
            'shipping_address' => ['required', 'string', 'max:255'],
            'shipping_province' => ['required', 'string', 'max:100'],
            'shipping_city' => ['required', 'string', 'max:100'],
            'shipping_district' => ['nullable', 'string', 'max:100'],
            'shipping_postal_code' => ['required', 'string', 'regex:/^[0-9]+$/', 'max:10'],
            'shipping_courier' => ['required', 'string', Rule::in(array_keys($shippingCosts))],
            'order_notes' => ['nullable', 'string', 'max:500'],
            'save_address' => ['nullable', 'boolean'],
        ], [
            'customer_name.required' => 'Nama lengkap wajib diisi.',
            'customer_name.max' => 'Nama lengkap maksimal 100 karakter.',
            'customer_email.required' => 'Email wajib diisi.',
            'customer_phone.required' => 'Nomor telepon wajib diisi.',
            'customer_phone.regex' => 'Nomor telepon hanya boleh berisi angka.',
            'shipping_address.required' => 'Alamat pengiriman wajib diisi.',
            'shipping_address.max' => 'Alamat pengiriman maksimal 255 karakter.',
            'shipping_city.required' => 'Kota/Kabupaten wajib diisi.',
            'shipping_province.required' => 'Provinsi wajib diisi.',
            'shipping_postal_code.required' => 'Kode pos wajib diisi.',
            'shipping_postal_code.regex' => 'Kode pos hanya boleh berisi angka.',
            'shipping_courier.required' => 'Pilihlah metode pengiriman.',
            'shipping_courier.in' => 'Metode pengiriman tidak valid.',
        ]);

        // Single active store for fulfillment
        $warehouse = Warehouse::where('is_active', true)->orderBy('id')->first();
        if (!$warehouse) {
            $warehouse = Warehouse::firstOrCreate(
                ['code' => 'TOKO-UTAMA'],
                [
                    'name' => 'Toko Its Vow',
                    'type' => 'store',
                    'address' => 'Bakungan, Wedomartani, Ngemplak, Sleman',
                    'phone' => '+62 888-0270-6779',
                    'is_active' => true,
                ]
            );
            if (!$warehouse->is_active) {
                $warehouse->update(['is_active' => true]);
            }
        }

        $courierName = $validated['shipping_courier'];
        $shippingCost = $shippingCosts[$courierName];

        try {
            /** @var Order $order */
            $order = DB::transaction(function () use ($cart, $validated, $warehouse, $shippingCost, $courierName, $user): Order {
                $cartItems = $cart->items()->lockForUpdate()->get();
                if ($cartItems->isEmpty()) {
                    throw new \Exception('Keranjang belanja Anda kosong.');
                }

                // Recalculate subtotal directly from database items
                $subtotal = 0;
                $orderItemsData = [];

                foreach ($cartItems as $cartItem) {
                    if ((int) $cartItem->quantity < 1) {
                        throw new \Exception('Jumlah item pada keranjang harus minimal 1 pcs.');
                    }

                    /** @var ProductVariant|null $variant */
                    $variant = ProductVariant::lockForUpdate()->with('product')->find($cartItem->product_variant_id);

                    if (!$variant || !$variant->is_active || !$variant->product || $variant->product->trashed() || !$variant->product->is_active) {
                        throw new \Exception("Produk {$variant?->sku} sudah tidak tersedia.");
                    }

                    if ($variant->available_stock < $cartItem->quantity) {
                        throw new \Exception("Stok untuk {$variant->product->name} ({$variant->size}/{$variant->color}) tidak mencukupi (sisa {$variant->available_stock} pcs).");
                    }

                    $unitPrice = (float) $variant->price;
                    $costPrice = (float) $variant->cost_price;
                    $itemSubtotal = $unitPrice * $cartItem->quantity;
                    $subtotal += $itemSubtotal;

                    $orderItemsData[] = [
                        'product_variant_id' => $variant->id,
                        'product_name' => $variant->product->name,
                        'sku' => $variant->sku,
                        'size' => $variant->size,
                        'color' => $variant->color,
                        'cost_price' => $costPrice,
                        'unit_price' => $unitPrice,
                        'quantity' => $cartItem->quantity,
                        'subtotal' => $itemSubtotal,
                    ];
                }

                $totalAmount = $subtotal + $shippingCost;
                $orderNumber = 'VOW-' . date('Ymd') . '-' . strtoupper(Str::random(5));
                $expiryMinutes = (int) config('services.midtrans.expiry_minutes', 60);

                $order = Order::create([
                    'order_number' => $orderNumber,
                    'user_id' => $user->id,
                    'warehouse_id' => $warehouse->id,
                    'customer_name' => $validated['customer_name'],
                    'customer_email' => $validated['customer_email'],
                    'customer_phone' => $validated['customer_phone'],
                    'shipping_address' => $validated['shipping_address'],
                    'shipping_province' => $validated['shipping_province'],
                    'shipping_city' => $validated['shipping_city'],
                    'shipping_district' => $validated['shipping_district'] ?? null,
                    'shipping_postal_code' => $validated['shipping_postal_code'],
                    'shipping_courier' => $courierName,
                    'subtotal' => $subtotal,
                    'shipping_cost' => $shippingCost,
                    'discount_amount' => 0.00,
                    'total_amount' => $totalAmount,
                    'payment_status' => Order::PAYMENT_PENDING,
                    'fulfillment_status' => Order::FULFILL_UNPAID,
                    'order_notes' => $validated['order_notes'] ?? null,
                    'reserved_until' => now()->addMinutes($expiryMinutes),
                    'is_stock_deducted' => false,
                    'is_reservation_released' => false,
                ]);

                foreach ($orderItemsData as $itemData) {
                    $itemData['order_id'] = $order->id;
                    OrderItem::create($itemData);
                }

                // Reserve inventory safely
                $this->inventoryService->reserveStockForOrder($order);

                // Save address if requested by customer
                if ($user && !empty($validated['save_address'])) {
                    CustomerAddress::updateOrCreate(
                        [
                            'user_id' => $user->id,
                            'recipient_name' => $validated['customer_name'],
                            'address_line' => $validated['shipping_address'],
                        ],
                        [
                            'phone_number' => $validated['customer_phone'],
                            'province' => $validated['shipping_province'],
                            'city' => $validated['shipping_city'],
                            'district' => $validated['shipping_district'] ?? null,
                            'postal_code' => $validated['shipping_postal_code'],
                            'is_default' => true,
                        ]
                    );
                }

                // Clear cart items
                $cart->items()->delete();

                return $order;
            });

            // Request Snap token from Midtrans without rolling back the created order on gateway hiccup
            $snapWarning = null;
            try {
                $this->midtransService->createSnapTransaction($order);
            } catch (\Throwable $e) {
                Log::error("Gagal membuat transaksi Snap Midtrans untuk pesanan #{$order->order_number}: {$e->getMessage()}");
                $snapWarning = 'Pesanan berhasil dibuat, namun koneksi ke gateway Midtrans sedang bermasalah. Silakan muat ulang halaman pembayaran untuk mencoba lagi.';
            }

            // Send Order Placed Notification Email
            try {
                if (!empty($order->customer_email)) {
                    Notification::route('mail', $order->customer_email)
                        ->notify(new OrderPlacedNotification($order));
                }
            } catch (\Exception $e) {
                Log::warning("Gagal mengirim email konfirmasi pesanan #{$order->order_number}: " . $e->getMessage());
            }

            $redirect = redirect()->route('orders.payment', $order);
            return $snapWarning
                ? $redirect->with('warning', $snapWarning)
                : $redirect->with('success', "Pesanan #{$order->order_number} berhasil dibuat! Silakan selesaikan pembayaran.");
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Gagal memproses checkout: ' . $e->getMessage());
        }
    }
}
