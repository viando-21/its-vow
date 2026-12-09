<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    // Payment statuses
    public const PAYMENT_PENDING = 'pending';
    public const PAYMENT_PAID = 'paid';
    public const PAYMENT_FAILED = 'failed';
    public const PAYMENT_EXPIRED = 'expired';
    public const PAYMENT_CANCELLED = 'cancelled';
    public const PAYMENT_REFUNDED = 'refunded';

    // Fulfillment statuses
    public const FULFILL_UNPAID = 'unpaid';
    public const FULFILL_AWAITING_PROCESSING = 'awaiting_processing';
    public const FULFILL_PROCESSING = 'processing';
    public const FULFILL_SHIPPED = 'shipped';
    public const FULFILL_COMPLETED = 'completed';
    public const FULFILL_CANCELLED = 'cancelled';

    protected $fillable = [
        'order_number',
        'user_id',
        'warehouse_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'shipping_address',
        'shipping_province',
        'shipping_city',
        'shipping_district',
        'shipping_postal_code',
        'shipping_courier',
        'subtotal',
        'shipping_cost',
        'discount_amount',
        'total_amount',
        'payment_status',
        'fulfillment_status',
        'order_notes',
        'admin_notes',
        'reserved_until',
        'is_stock_deducted',
        'is_reservation_released',
        'paid_at',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'reserved_until' => 'datetime',
        'is_stock_deducted' => 'boolean',
        'is_reservation_released' => 'boolean',
        'paid_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderByDesc('created_at');
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return match($this->payment_status) {
            self::PAYMENT_PENDING => 'Menunggu Pembayaran',
            self::PAYMENT_PAID => 'Lunas',
            self::PAYMENT_FAILED => 'Gagal',
            self::PAYMENT_EXPIRED => 'Kedaluwarsa',
            self::PAYMENT_CANCELLED => 'Dibatalkan',
            self::PAYMENT_REFUNDED => 'Dikembalikan (Refund)',
            default => ucfirst($this->payment_status),
        };
    }

    public function getPaymentStatusBadgeClassAttribute(): string
    {
        return match($this->payment_status) {
            self::PAYMENT_PENDING => 'bg-warning text-dark',
            self::PAYMENT_PAID => 'bg-success',
            self::PAYMENT_FAILED => 'bg-danger',
            self::PAYMENT_EXPIRED => 'bg-secondary',
            self::PAYMENT_CANCELLED => 'bg-dark',
            self::PAYMENT_REFUNDED => 'bg-info text-dark',
            default => 'bg-light text-dark',
        };
    }

    public function getFulfillmentStatusLabelAttribute(): string
    {
        return match($this->fulfillment_status) {
            self::FULFILL_UNPAID => 'Menunggu Pembayaran',
            self::FULFILL_AWAITING_PROCESSING => 'Menunggu Diproses',
            self::FULFILL_PROCESSING => 'Sedang Diproses',
            self::FULFILL_SHIPPED => 'Sedang Dikirim',
            self::FULFILL_COMPLETED => 'Selesai',
            self::FULFILL_CANCELLED => 'Dibatalkan',
            default => ucfirst($this->fulfillment_status),
        };
    }

    public function getFulfillmentStatusBadgeClassAttribute(): string
    {
        return match($this->fulfillment_status) {
            self::FULFILL_UNPAID => 'bg-secondary',
            self::FULFILL_AWAITING_PROCESSING => 'bg-warning text-dark',
            self::FULFILL_PROCESSING => 'bg-info text-dark',
            self::FULFILL_SHIPPED => 'bg-primary',
            self::FULFILL_COMPLETED => 'bg-success',
            self::FULFILL_CANCELLED => 'bg-danger',
            default => 'bg-light text-dark',
        };
    }

    public function getFullShippingAddressAttribute(): string
    {
        $parts = array_filter([
            $this->shipping_address,
            $this->shipping_district,
            $this->shipping_city,
            $this->shipping_province,
            $this->shipping_postal_code,
        ]);
        return implode(', ', $parts);
    }

    public function isPendingPayment(): bool
    {
        return $this->payment_status === self::PAYMENT_PENDING;
    }

    public function isPaid(): bool
    {
        return $this->payment_status === self::PAYMENT_PAID;
    }
}
