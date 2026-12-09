<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StockOpnameSession extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_ADJUSTED = 'adjusted';

    protected $fillable = [
        'session_number',
        'warehouse_id',
        'warehouse_location_id',
        'session_date',
        'status',
        'title',
        'notes',
        'created_by',
        'completed_by',
        'completed_at',
        'adjusted_by',
        'adjusted_at',
        'total_items_checked',
        'total_system_stock',
        'total_physical_stock',
        'total_discrepancy_units',
        'total_discrepancy_value',
    ];

    protected $casts = [
        'session_date' => 'date',
        'completed_at' => 'datetime',
        'adjusted_at' => 'datetime',
        'total_items_checked' => 'integer',
        'total_system_stock' => 'integer',
        'total_physical_stock' => 'integer',
        'total_discrepancy_units' => 'integer',
        'total_discrepancy_value' => 'decimal:2',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(WarehouseLocation::class, 'warehouse_location_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function completedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function adjustedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adjusted_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockOpnameItem::class);
    }

    public function adjustment(): HasOne
    {
        return $this->hasOne(StockAdjustment::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_IN_PROGRESS => 'Sedang Berjalan',
            self::STATUS_COMPLETED => 'Selesai Dihitung',
            self::STATUS_ADJUSTED => 'Telah Disesuaikan',
            default => ucfirst($this->status),
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match($this->status) {
            self::STATUS_DRAFT => 'bg-secondary',
            self::STATUS_IN_PROGRESS => 'bg-info text-dark',
            self::STATUS_COMPLETED => 'bg-primary',
            self::STATUS_ADJUSTED => 'bg-success',
            default => 'bg-light text-dark',
        };
    }

    /**
     * Recalculate summary metrics for this session
     */
    public function recalculateSummary(): void
    {
        $items = $this->items;

        $this->total_items_checked = $items->whereNotNull('physical_count')->count();
        $this->total_system_stock = (int) $items->sum('system_stock');
        $this->total_physical_stock = (int) $items->whereNotNull('physical_count')->sum('physical_count');
        $this->total_discrepancy_units = (int) $items->sum('difference_units');
        $this->total_discrepancy_value = (float) $items->sum('difference_value');
        $this->save();
    }
}
