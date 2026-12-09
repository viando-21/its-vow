<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'midtrans_snap_token',
        'midtrans_redirect_url',
        'midtrans_transaction_id',
        'payment_type',
        'bank',
        'va_number',
        'gross_amount',
        'transaction_time',
        'settlement_time',
        'transaction_status',
        'fraud_status',
        'status_code',
        'status_message',
        'raw_response',
    ];

    protected $casts = [
        'gross_amount' => 'decimal:2',
        'transaction_time' => 'datetime',
        'settlement_time' => 'datetime',
        'raw_response' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function getPaymentChannelDisplayAttribute(): string
    {
        if ($this->payment_type === 'bank_transfer' && $this->bank) {
            return 'Virtual Account ' . strtoupper($this->bank);
        }
        if ($this->payment_type === 'qris') {
            return 'QRIS (GoPay/ShopeePay/BCA)';
        }
        if ($this->payment_type === 'cstore') {
            return 'Indomaret / Alfamart';
        }
        if ($this->payment_type === 'credit_card') {
            return 'Kartu Kredit / Debit';
        }
        if ($this->payment_type === 'gopay') {
            return 'GoPay';
        }
        if ($this->payment_type === 'shopeepay') {
            return 'ShopeePay';
        }
        return strtoupper($this->payment_type ?? 'Midtrans Payment');
    }
}
