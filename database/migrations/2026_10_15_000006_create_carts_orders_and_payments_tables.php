<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('session_id')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->integer('quantity')->default(1);
            $table->timestamps();

            $table->unique(['cart_id', 'product_variant_id']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->string('customer_name');
            $table->string('customer_email');
            $table->string('customer_phone');
            $table->text('shipping_address');
            $table->string('shipping_province');
            $table->string('shipping_city');
            $table->string('shipping_district')->nullable();
            $table->string('shipping_postal_code', 10);
            $table->string('shipping_courier')->default('Standard Delivery');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('shipping_cost', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->enum('payment_status', ['pending', 'paid', 'failed', 'expired', 'cancelled', 'refunded'])
                  ->default('pending')->index();
            $table->enum('fulfillment_status', ['unpaid', 'awaiting_processing', 'processing', 'shipped', 'completed', 'cancelled'])
                  ->default('unpaid')->index();
            $table->text('order_notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamp('reserved_until')->nullable();
            $table->boolean('is_stock_deducted')->default(false)->index();
            $table->boolean('is_reservation_released')->default(false)->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->string('product_name');
            $table->string('sku');
            $table->string('size');
            $table->string('color');
            $table->decimal('cost_price', 12, 2);
            $table->decimal('unit_price', 12, 2);
            $table->integer('quantity');
            $table->decimal('subtotal', 12, 2);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('midtrans_snap_token')->nullable();
            $table->text('midtrans_redirect_url')->nullable();
            $table->string('midtrans_transaction_id')->nullable()->index();
            $table->string('payment_type')->nullable(); // qris, bank_transfer, credit_card, etc.
            $table->string('bank')->nullable();
            $table->string('va_number')->nullable();
            $table->decimal('gross_amount', 12, 2);
            $table->timestamp('transaction_time')->nullable();
            $table->timestamp('settlement_time')->nullable();
            $table->string('transaction_status')->default('pending')->index();
            $table->string('fraud_status')->nullable();
            $table->string('status_code')->nullable();
            $table->text('status_message')->nullable();
            $table->longText('raw_response')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('midtrans_transaction_id')->nullable()->index();
            $table->string('status_code')->nullable();
            $table->string('transaction_status')->nullable();
            $table->text('signature_key')->nullable();
            $table->boolean('is_signature_valid')->default(false);
            $table->boolean('is_processed')->default(false)->index();
            $table->longText('payload');
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('previous_payment_status')->nullable();
            $table->string('new_payment_status')->nullable();
            $table->string('previous_fulfillment_status')->nullable();
            $table->string('new_fulfillment_status')->nullable();
            $table->text('comment')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('payment_notifications');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};
