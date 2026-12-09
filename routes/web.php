<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProductVariantController as AdminProductVariantController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StockMovementController;
use App\Http\Controllers\Admin\StockOpnameController;
use App\Http\Controllers\Admin\WarehouseController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Storefront & Customer Routes
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/about', [HomeController::class, 'about'])->name('about');
Route::get('/contact', [HomeController::class, 'contact'])->name('contact');

// Legal & Store Policies
Route::get('/privacy-policy', [HomeController::class, 'privacyPolicy'])->name('privacy.policy');
Route::get('/terms-conditions', [HomeController::class, 'termsConditions'])->name('terms.conditions');
Route::get('/shipping-policy', [HomeController::class, 'shippingPolicy'])->name('shipping.policy');
Route::get('/return-policy', [HomeController::class, 'returnPolicy'])->name('return.policy');

Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/product/{slug}', [ShopController::class, 'show'])->name('shop.show');

// Authenticated Customer Cart, Checkout, Orders & Profile
Route::middleware('auth')->group(function () {
    // Shopping Cart
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
    Route::patch('/cart/item/{item}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/item/{item}', [CartController::class, 'remove'])->name('cart.remove');

    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'process'])->name('checkout.process');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/payment', [OrderController::class, 'paymentPage'])->name('orders.payment');
    Route::get('/orders/{order}/status', [OrderController::class, 'checkStatus'])->name('orders.status');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
});

/*
|--------------------------------------------------------------------------
| Midtrans Payment Gateway Webhook Endpoint
|--------------------------------------------------------------------------
*/
Route::post('/webhook/midtrans', [MidtransWebhookController::class, 'handle'])->name('webhook.midtrans');
Route::post('/payments/notification', [MidtransWebhookController::class, 'handle'])->name('payments.notification');

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Google OAuth 2.0 Routes
Route::get('/auth/google', [GoogleAuthController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');

// Email Verification Routes
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [VerificationController::class, 'show'])->name('verification.notice');
    Route::post('/email/verification-notification', [VerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});
Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

// Forgot & Reset Password Routes
Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('/reset-password/{token}', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [ForgotPasswordController::class, 'reset'])->name('password.update');

/*
|--------------------------------------------------------------------------
| Admin Operations & Stock Opname System Routes
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Products & Variations
    Route::get('categories', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::post('categories', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::patch('categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
    Route::delete('categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');
    Route::resource('products', AdminProductController::class);
    Route::delete('products/images/{image}', [AdminProductController::class, 'deleteImage'])->name('products.images.delete');
    Route::post('products/images/{image}/primary', [AdminProductController::class, 'setPrimaryImage'])->name('products.images.primary');

    // SKU Variants
    Route::get('variants', [AdminProductVariantController::class, 'index'])->name('variants.index');
    Route::post('products/{product}/variants', [AdminProductVariantController::class, 'store'])->name('variants.store');
    Route::patch('variants/{variant}', [AdminProductVariantController::class, 'update'])->name('variants.update');
    Route::delete('variants/{variant}', [AdminProductVariantController::class, 'destroy'])->name('variants.destroy');

    // Warehouses & Locations (Rak)
    Route::get('warehouses', [WarehouseController::class, 'index'])->name('warehouses.index');
    Route::post('warehouses', [WarehouseController::class, 'store'])->name('warehouses.store');
    Route::patch('warehouses/{warehouse}', [WarehouseController::class, 'update'])->name('warehouses.update');
    Route::post('warehouses/{warehouse}/locations', [WarehouseController::class, 'storeLocation'])->name('warehouses.locations.store');
    Route::patch('warehouses/locations/{location}', [WarehouseController::class, 'updateLocation'])->name('warehouses.locations.update');
    Route::delete('warehouses/locations/{location}', [WarehouseController::class, 'destroyLocation'])->name('warehouses.locations.destroy');

    // Stock Movements & Manual Stock In / Stock Out
    Route::get('inventory/movements', [StockMovementController::class, 'index'])->name('inventory.movements');
    Route::get('inventory/stock-in', [StockMovementController::class, 'createStockIn'])->name('inventory.stock_in');
    Route::post('inventory/stock-in', [StockMovementController::class, 'storeStockIn'])->name('inventory.stock_in.store');
    Route::get('inventory/stock-out', [StockMovementController::class, 'createStockOut'])->name('inventory.stock_out');
    Route::post('inventory/stock-out', [StockMovementController::class, 'storeStockOut'])->name('inventory.stock_out.store');

    // Stock Opname
    Route::get('stock-opname', [StockOpnameController::class, 'index'])->name('stock_opname.index');
    Route::get('stock-opname/create', [StockOpnameController::class, 'create'])->name('stock_opname.create');
    Route::post('stock-opname', [StockOpnameController::class, 'store'])->name('stock_opname.store');
    Route::get('stock-opname/{session}/worksheet', [StockOpnameController::class, 'worksheet'])->name('stock_opname.worksheet');
    Route::post('stock-opname/{session}/save-counts', [StockOpnameController::class, 'saveCounts'])->name('stock_opname.save_counts');
    Route::post('stock-opname/{session}/complete', [StockOpnameController::class, 'complete'])->name('stock_opname.complete');
    Route::post('stock-opname/{session}/adjust', [StockOpnameController::class, 'adjust'])->name('stock_opname.adjust');
    Route::get('stock-opname/{session}/print-worksheet', [StockOpnameController::class, 'printWorksheet'])->name('stock_opname.print_worksheet');
    Route::get('stock-opname/{session}/export', [StockOpnameController::class, 'export'])->name('stock_opname.export');

    // Orders & Fulfillment
    Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
    Route::patch('orders/{order}/fulfillment', [AdminOrderController::class, 'updateFulfillment'])->name('orders.fulfillment');
    Route::post('orders/{order}/sync-midtrans', [AdminOrderController::class, 'syncMidtrans'])->name('orders.sync_midtrans');

    // Velocity Analytics (Fast-moving & Slow-moving)
    Route::get('analytics/velocity', [AnalyticsController::class, 'velocity'])->name('analytics.velocity');

    // Reports Hub
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');

    // Settings
    Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('settings', [SettingController::class, 'update'])->name('settings.update');
});
