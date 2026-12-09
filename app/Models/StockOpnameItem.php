<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOpnameItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'stock_opname_session_id',
        'product_variant_id',
        'warehouse_location_id',
        'system_stock',
        'physical_count',
        'difference_units',
        'cost_price',
        'difference_value',
        'notes',
        'is_adjusted',
    ];

    protected $casts = [
        'system_stock' => 'integer',
        'physical_count' => 'integer',
        'difference_units' => 'integer',
        'cost_price' => 'decimal:2',
        'difference_value' => 'decimal:2',
        'is_adjusted' => 'boolean',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(StockOpnameSession::class, 'stock_opname_session_id');
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class)->withTrashed();
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(WarehouseLocation::class, 'warehouse_location_id');
    }

    /**
     * Set physical count and auto-calculate difference units and value
     */
    public function setPhysicalCountAndCalculate(?int $physicalCount): void
    {
        $this->physical_count = $physicalCount;
        if ($physicalCount === null) {
            $this->difference_units = 0;
            $this->difference_value = 0.00;
        } else {
            $this->difference_units = $physicalCount - $this->system_stock;
            $this->difference_value = $this->difference_units * (float) $this->cost_price;
        }
    }

    public function getDiscrepancyStatusAttribute(): string
    {
        if ($this->physical_count === null) {
            return 'uncounted';
        }
        if ($this->difference_units > 0) {
            return 'surplus'; // Kelebihan fisik
        }
        if ($this->difference_units < 0) {
            return 'deficit'; // Kekurangan fisik
        }
        return 'match'; // Cocok
    }

    public function getDiscrepancyBadgeClassAttribute(): string
    {
        return match($this->discrepancy_status) {
            'surplus' => 'badge bg-success',
            'deficit' => 'badge bg-danger',
            'match' => 'badge bg-secondary',
            default => 'badge bg-light text-dark',
        };
    }
}
