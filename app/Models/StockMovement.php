<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use HasFactory;

    public const TYPE_INITIAL = 'initial';
    public const TYPE_STOCK_IN = 'stock_in';
    public const TYPE_STOCK_OUT = 'stock_out';
    public const TYPE_ONLINE_SALE = 'online_sale';
    public const TYPE_OPNAME_CORRECTION = 'stock_opname_correction';
    public const TYPE_MANUAL_ADJUSTMENT = 'manual_adjustment';
    public const TYPE_RESERVATION = 'reservation';
    public const TYPE_RELEASE_RESERVATION = 'release_reservation';

    protected $fillable = [
        'movement_number',
        'type',
        'product_variant_id',
        'warehouse_id',
        'warehouse_location_id',
        'quantity',
        'stock_before',
        'stock_after',
        'cost_price_at_moment',
        'reference_type',
        'reference_id',
        'user_id',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'stock_before' => 'integer',
        'stock_after' => 'integer',
        'cost_price_at_moment' => 'decimal:2',
    ];

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(WarehouseLocation::class, 'warehouse_location_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return match($this->type) {
            self::TYPE_INITIAL => 'Stok Awal',
            self::TYPE_STOCK_IN => 'Stok Masuk',
            self::TYPE_STOCK_OUT => 'Stok Keluar',
            self::TYPE_ONLINE_SALE => 'Penjualan Online',
            self::TYPE_OPNAME_CORRECTION => 'Koreksi Stock Opname',
            self::TYPE_MANUAL_ADJUSTMENT => 'Penyesuaian Manual',
            self::TYPE_RESERVATION => 'Reservasi Checkout',
            self::TYPE_RELEASE_RESERVATION => 'Pelepasan Reservasi',
            default => ucfirst(str_replace('_', ' ', $this->type)),
        };
    }

    public function getTypeBadgeClassAttribute(): string
    {
        return match($this->type) {
            self::TYPE_INITIAL => 'bg-secondary',
            self::TYPE_STOCK_IN => 'bg-success',
            self::TYPE_STOCK_OUT, self::TYPE_ONLINE_SALE => 'bg-danger',
            self::TYPE_OPNAME_CORRECTION => 'bg-info text-dark',
            self::TYPE_MANUAL_ADJUSTMENT => 'bg-warning text-dark',
            self::TYPE_RESERVATION => 'bg-dark',
            self::TYPE_RELEASE_RESERVATION => 'bg-primary',
            default => 'bg-light text-dark',
        };
    }
}
