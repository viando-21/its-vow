<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentNotification extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'midtrans_transaction_id',
        'status_code',
        'transaction_status',
        'signature_key',
        'is_signature_valid',
        'is_processed',
        'payload',
        'ip_address',
    ];

    protected $casts = [
        'is_signature_valid' => 'boolean',
        'is_processed' => 'boolean',
        'payload' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
