<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PaymentNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class MidtransService
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {
        $this->configure();
    }

    protected function configure(): void
    {
        Config::$serverKey = (string) config('services.midtrans.server_key', '');
        Config::$isProduction = (bool) config('services.midtrans.is_production', false);
        Config::$isSanitized = (bool) config('services.midtrans.is_sanitized', true);
        Config::$is3ds = (bool) config('services.midtrans.is_3ds', true);
    }

    public function getClientKey(): string
    {
        return (string) config('services.midtrans.client_key', '');
    }

    public function getSnapJsUrl(): string
    {
        return Config::$isProduction
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    /**
     * Create Midtrans Snap transaction token for an Order
     */
    public function createSnapTransaction(Order $order): array
    {
        $this->configure();

        $items = [];
        foreach ($order->items as $item) {
            $items[] = [
                'id' => (string) $item->product_variant_id,
                'price' => (int) round($item->unit_price),
                'quantity' => (int) $item->quantity,
                'name' => mb_strimwidth($item->product_name . ' (' . $item->size . '/' . $item->color . ')', 0, 45, '...'),
            ];
        }

        if ($order->shipping_cost > 0) {
            $items[] = [
                'id' => 'SHIPPING',
                'price' => (int) round($order->shipping_cost),
                'quantity' => 1,
                'name' => 'Biaya Ongkir (' . $order->shipping_courier . ')',
            ];
        }

        if ($order->discount_amount > 0) {
            $items[] = [
                'id' => 'DISCOUNT',
                'price' => -(int) round($order->discount_amount),
                'quantity' => 1,
                'name' => 'Diskon Pesanan',
            ];
        }

        $grossAmount = (int) round($order->total_amount);

        $params = [
            'transaction_details' => [
                'order_id' => $order->order_number,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => $items,
            'customer_details' => [
                'first_name' => $order->customer_name,
                'email' => $order->customer_email,
                'phone' => $order->customer_phone,
                'shipping_address' => [
                    'first_name' => $order->customer_name,
                    'phone' => $order->customer_phone,
                    'address' => $order->shipping_address,
                    'city' => $order->shipping_city,
                    'postal_code' => $order->shipping_postal_code,
                    'country_code' => 'IDN',
                ],
            ],
            'expiry' => [
                'start_time' => date('Y-m-d H:i:s O'),
                'unit' => 'minute',
                'duration' => (int) config('services.midtrans.expiry_minutes', 60),
            ],
        ];

        try {
            if (app()->environment('testing') && !config('services.midtrans.live_api_test', false)) {
                $token = 'mock-snap-' . \Illuminate\Support\Str::random(20);
                $redirectUrl = 'https://app.sandbox.midtrans.com/snap/v2/vtweb/' . $token;

                Payment::updateOrCreate(
                    ['order_id' => $order->id],
                    [
                        'midtrans_snap_token' => $token,
                        'midtrans_redirect_url' => $redirectUrl,
                        'gross_amount' => $order->total_amount,
                        'transaction_status' => 'pending',
                    ]
                );

                return [
                    'token' => $token,
                    'redirect_url' => $redirectUrl,
                ];
            }

            $snapResponse = Snap::createTransaction($params);
            $token = $snapResponse->token ?? null;
            $redirectUrl = $snapResponse->redirect_url ?? null;

            Payment::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'midtrans_snap_token' => $token,
                    'midtrans_redirect_url' => $redirectUrl,
                    'gross_amount' => $order->total_amount,
                    'transaction_status' => 'pending',
                ]
            );

            return [
                'token' => $token,
                'redirect_url' => $redirectUrl,
            ];
        } catch (\Exception $e) {
            Log::error("Midtrans Snap transaction error: {$e->getMessage()}", [
                'order_number' => $order->order_number,
            ]);
            throw $e;
        }
    }

    /**
     * Verify SHA512 signature from Midtrans notification
     */
    public function verifySignature(string $orderId, string $statusCode, string $grossAmount, string $signature): bool
    {
        $serverKey = trim((string) config('services.midtrans.server_key', ''));
        if ($serverKey === '') {
            return false;
        }

        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Best-effort cancellation of a remote Midtrans transaction when an order expires or is cancelled locally.
     */
    public function cancelTransaction(Order $order): void
    {
        $this->configure();

        if (app()->environment('testing') && !config('services.midtrans.live_api_test', false)) {
            return;
        }

        if (trim(Config::$serverKey) === '') {
            return;
        }

        try {
            Transaction::cancel($order->order_number);
        } catch (\Throwable $e) {
            Log::warning("Midtrans remote cancel warning for #{$order->order_number}: {$e->getMessage()}");
        }
    }

    /**
     * Process incoming webhook notification from Midtrans
     */
    public function processNotification(array $payload, ?string $clientIp = null): array
    {
        $this->configure();

        $orderId = $payload['order_id'] ?? null;
        $statusCode = $payload['status_code'] ?? null;
        $grossAmount = $payload['gross_amount'] ?? null;
        $signatureKey = $payload['signature_key'] ?? null;
        $transactionStatus = $payload['transaction_status'] ?? null;
        $fraudStatus = $payload['fraud_status'] ?? null;
        $transactionId = $payload['transaction_id'] ?? null;
        $paymentType = $payload['payment_type'] ?? null;

        if (!$orderId) {
            return ['status' => 'error', 'message' => 'Missing order_id in notification'];
        }

        $order = Order::where('order_number', $orderId)->first();
        if (!$order) {
            return ['status' => 'error', 'message' => "Order #{$orderId} not found"];
        }

        $isSignatureValid = false;
        if ($orderId && $statusCode && $grossAmount && $signatureKey) {
            $isSignatureValid = $this->verifySignature($orderId, $statusCode, $grossAmount, $signatureKey);
        }

        // Record audit trail in payment_notifications
        PaymentNotification::create([
            'order_id' => $order->id,
            'midtrans_transaction_id' => $transactionId,
            'status_code' => $statusCode,
            'transaction_status' => $transactionStatus,
            'signature_key' => $signatureKey,
            'is_signature_valid' => $isSignatureValid,
            'is_processed' => $isSignatureValid,
            'payload' => $payload,
            'ip_address' => $clientIp,
        ]);

        if (!$isSignatureValid) {
            Log::warning("Invalid Midtrans signature for order {$orderId}");
            return ['status' => 'error', 'message' => 'Invalid signature key'];
        }

        // Verify gross amount matches order total to prevent amount tampering
        if ((int) round((float) $grossAmount) !== (int) round((float) $order->total_amount)) {
            Log::warning("Midtrans gross_amount mismatch for order {$orderId}", [
                'expected' => $order->total_amount,
                'received' => $grossAmount,
            ]);
            return ['status' => 'error', 'message' => 'Gross amount mismatch'];
        }

        // Extract payment channel details
        $bank = null;
        $vaNumber = null;
        if (!empty($payload['va_numbers'][0])) {
            $bank = $payload['va_numbers'][0]['bank'] ?? null;
            $vaNumber = $payload['va_numbers'][0]['va_number'] ?? null;
        } elseif (!empty($payload['permata_va_number'])) {
            $bank = 'permata';
            $vaNumber = $payload['permata_va_number'];
        } elseif (!empty($payload['biller_code'])) {
            $bank = 'mandiri';
            $vaNumber = $payload['bill_key'] ?? null;
        }

        $sendPaidNotification = false;
        $lateConflict = false;

        DB::transaction(function () use (
            $order,
            $payload,
            $transactionId,
            $paymentType,
            $bank,
            $vaNumber,
            $grossAmount,
            $transactionStatus,
            $fraudStatus,
            $statusCode,
            &$sendPaidNotification,
            &$lateConflict
        ) {
            $lockedOrder = Order::lockForUpdate()->find($order->id);

            $payment = Payment::firstOrNew(['order_id' => $lockedOrder->id]);
            $applyPaymentMetadata = function (Payment $targetPayment) use (
                $transactionId,
                $paymentType,
                $bank,
                $vaNumber,
                $grossAmount,
                $statusCode,
                $fraudStatus,
                $payload
            ): void {
                $targetPayment->midtrans_transaction_id = $transactionId;
                $targetPayment->payment_type = $paymentType;
                $targetPayment->bank = $bank ?? $targetPayment->bank;
                $targetPayment->va_number = $vaNumber ?? $targetPayment->va_number;
                $targetPayment->gross_amount = (float) $grossAmount;
                $targetPayment->fraud_status = $fraudStatus;
                $targetPayment->status_code = $statusCode;
                $targetPayment->status_message = $payload['status_message'] ?? null;
                $targetPayment->transaction_time = !empty($payload['transaction_time']) ? $payload['transaction_time'] : now();
                $targetPayment->raw_response = $payload;
            };

            $previousPaymentStatus = $lockedOrder->payment_status;
            $previousFulfillStatus = $lockedOrder->fulfillment_status;

            // Case A: Already paid orders only accept post-settlement reversals; ignore stale/duplicate updates
            if ($lockedOrder->payment_status === Order::PAYMENT_PAID) {
                if (in_array($transactionStatus, ['refund', 'partial_refund', 'chargeback', 'partial_chargeback'], true)) {
                    $applyPaymentMetadata($payment);
                    $payment->transaction_status = $transactionStatus;
                    $payment->save();

                    $lockedOrder->payment_status = Order::PAYMENT_REFUNDED;
                    if (in_array($lockedOrder->fulfillment_status, [Order::FULFILL_AWAITING_PROCESSING, Order::FULFILL_PROCESSING], true)) {
                        $lockedOrder->fulfillment_status = Order::FULFILL_CANCELLED;
                        $this->inventoryService->restoreDeductedStock(
                            $lockedOrder,
                            null,
                            "Pengembalian stok otomatis karena status Midtrans {$transactionStatus} pada Pesanan #{$lockedOrder->order_number}"
                        );
                    }
                    $lockedOrder->save();

                    OrderStatusHistory::create([
                        'order_id' => $lockedOrder->id,
                        'previous_payment_status' => $previousPaymentStatus,
                        'new_payment_status' => Order::PAYMENT_REFUNDED,
                        'previous_fulfillment_status' => $previousFulfillStatus,
                        'new_fulfillment_status' => $lockedOrder->fulfillment_status,
                        'comment' => "Status pembayaran berubah menjadi Refunded / Reversal via Midtrans ({$transactionStatus})",
                    ]);
                }

                return;
            }

            // Case B: Already refunded orders are terminal
            if ($lockedOrder->payment_status === Order::PAYMENT_REFUNDED) {
                return;
            }

            // Case C: Cancelled / Expired / Failed orders must detect late settlement conflicts instead of corrupting state
            if (in_array($lockedOrder->payment_status, [Order::PAYMENT_CANCELLED, Order::PAYMENT_EXPIRED, Order::PAYMENT_FAILED], true)) {
                if ($transactionStatus === 'settlement' || ($transactionStatus === 'capture' && $fraudStatus === 'accept')) {
                    Log::critical("Late Midtrans settlement received for {$lockedOrder->payment_status} order #{$lockedOrder->order_number}", [
                        'transaction_id' => $transactionId,
                        'gross_amount' => $grossAmount,
                    ]);

                    $applyPaymentMetadata($payment);
                    $payment->transaction_status = 'late_settlement_conflict';
                    $payment->settlement_time = !empty($payload['settlement_time']) ? $payload['settlement_time'] : now();
                    $payment->save();

                    OrderStatusHistory::create([
                        'order_id' => $lockedOrder->id,
                        'previous_payment_status' => $previousPaymentStatus,
                        'new_payment_status' => $lockedOrder->payment_status,
                        'previous_fulfillment_status' => $previousFulfillStatus,
                        'new_fulfillment_status' => $lockedOrder->fulfillment_status,
                        'comment' => "Peringatan konflik: Pembayaran terlambat diterima dari Midtrans ({$transactionId}) setelah pesanan {$lockedOrder->payment_status}. Perlu rekonsiliasi/refund manual.",
                    ]);

                    $lateConflict = true;
                }

                return;
            }

            // Case D: Pending orders (normal lifecycle transitions)
            $applyPaymentMetadata($payment);
            $payment->transaction_status = $transactionStatus;

            if ($transactionStatus === 'settlement' || ($transactionStatus === 'capture' && $fraudStatus === 'accept')) {
                $payment->settlement_time = !empty($payload['settlement_time']) ? $payload['settlement_time'] : now();
                $payment->save();

                $lockedOrder->payment_status = Order::PAYMENT_PAID;
                $lockedOrder->fulfillment_status = Order::FULFILL_AWAITING_PROCESSING;
                $lockedOrder->paid_at = now();
                $lockedOrder->save();

                // Idempotently deduct stock and clear reservation
                $this->inventoryService->deductStockOnPaymentSuccess($lockedOrder);

                OrderStatusHistory::create([
                    'order_id' => $lockedOrder->id,
                    'previous_payment_status' => $previousPaymentStatus,
                    'new_payment_status' => Order::PAYMENT_PAID,
                    'previous_fulfillment_status' => $previousFulfillStatus,
                    'new_fulfillment_status' => Order::FULFILL_AWAITING_PROCESSING,
                    'comment' => "Pembayaran berhasil diverifikasi via Midtrans ({$payment->payment_channel_display})",
                ]);

                $sendPaidNotification = true;
            } elseif (in_array($transactionStatus, ['expire', 'cancel', 'deny'])) {
                $payment->save();

                $newStatus = match($transactionStatus) {
                    'expire' => Order::PAYMENT_EXPIRED,
                    'cancel' => Order::PAYMENT_CANCELLED,
                    default => Order::PAYMENT_FAILED,
                };

                $lockedOrder->payment_status = $newStatus;
                $lockedOrder->fulfillment_status = Order::FULFILL_CANCELLED;
                $lockedOrder->save();

                // Safely release stock reservation back to available pool
                $this->inventoryService->releaseReservation($lockedOrder);

                OrderStatusHistory::create([
                    'order_id' => $lockedOrder->id,
                    'previous_payment_status' => $previousPaymentStatus,
                    'new_payment_status' => $newStatus,
                    'previous_fulfillment_status' => $previousFulfillStatus,
                    'new_fulfillment_status' => Order::FULFILL_CANCELLED,
                    'comment' => "Pesanan dibatalkan / gagal bayar status Midtrans: {$transactionStatus}",
                ]);
            } else {
                $payment->save();
            }
        });

        $order->refresh();

        if ($sendPaidNotification) {
            try {
                if (!empty($order->customer_email)) {
                    \Illuminate\Support\Facades\Notification::route('mail', $order->customer_email)
                        ->notify(new \App\Notifications\PaymentSuccessNotification($order));
                }
            } catch (\Exception $e) {
                Log::warning("Gagal mengirim email pelunasan pesanan #{$order->order_number}: " . $e->getMessage());
            }
        }

        if ($lateConflict) {
            return [
                'status' => 'conflict',
                'order_number' => $order->order_number,
                'payment_status' => $order->payment_status,
                'message' => 'Late settlement received for cancelled/expired order; flagged for manual reconciliation',
            ];
        }

        return [
            'status' => 'success',
            'order_number' => $order->order_number,
            'payment_status' => $order->payment_status,
        ];
    }

    /**
     * Check transaction status directly with Midtrans API for manual reconciliation
     */
    public function syncTransactionStatus(Order $order): array
    {
        $this->configure();

        $serverKey = trim((string) config('services.midtrans.server_key', ''));
        if ($serverKey === '') {
            return [
                'status' => 'error',
                'message' => 'MIDTRANS_SERVER_KEY belum dikonfigurasi.',
            ];
        }

        try {
            $statusObj = Transaction::status($order->order_number);
            $payload = json_decode(json_encode($statusObj), true) ?: [];

            // Generate internal signature since direct status API response doesn't carry signature_key
            $statusCode = (string) ($payload['status_code'] ?? '200');
            $grossAmount = (string) ($payload['gross_amount'] ?? (string) round($order->total_amount));
            $payload['signature_key'] = hash('sha512', $order->order_number . $statusCode . $grossAmount . $serverKey);

            return $this->processNotification($payload, '127.0.0.1');
        } catch (\Throwable $e) {
            Log::error("Midtrans sync error: {$e->getMessage()}");
            return [
                'status' => 'error',
                'message' => $e->getMessage(),
            ];
        }
    }
}
