<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $product_id
 * @property string $sku
 * @property string $size
 * @property string $color
 * @property string|null $color_code
 * @property float|string $additional_price
 * @property int $physical_stock
 * @property int $reserved_stock
 * @property int $min_stock_threshold
 * @property bool $is_active
 * @property-read Product|null $product
 * @property-read int $available_stock
 * @property-read float $price
 * @property-read float $cost_price
 */
class ProductVariant extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'product_id',
        'sku',
        'size',
        'color',
        'color_code',
        'additional_price',
        'physical_stock',
        'reserved_stock',
        'min_stock_threshold',
        'is_active',
    ];

    protected $casts = [
        'additional_price' => 'decimal:2',
        'physical_stock' => 'integer',
        'reserved_stock' => 'integer',
        'min_stock_threshold' => 'integer',
        'is_active' => 'boolean',
    ];

    protected $appends = [
        'available_stock',
        'price',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function inventoryBalances(): HasMany
    {
        return $this->hasMany(InventoryBalance::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function getAvailableStockAttribute(): int
    {
        return max(0, (int) $this->physical_stock - (int) $this->reserved_stock);
    }

    public function getPriceAttribute(): float
    {
        $base = $this->product ? (float) $this->product->base_price : 0;
        return $base + (float) $this->additional_price;
    }

    public function getCostPriceAttribute(): float
    {
        return $this->product ? (float) $this->product->cost_price : 0;
    }

    public function isLowStock(): bool
    {
        return $this->physical_stock <= $this->min_stock_threshold;
    }

    public function isOutOfStock(): bool
    {
        return $this->available_stock <= 0;
    }

    public function canFulfill(int $quantity): bool
    {
        return $this->available_stock >= $quantity;
    }
}
