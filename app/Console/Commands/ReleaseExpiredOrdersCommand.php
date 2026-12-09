<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Services\InventoryService;
use App\Services\MidtransService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReleaseExpiredOrdersCommand extends Command
{
    protected $signature = 'orders:release-expired';

    protected $description = 'Membatalkan pesanan pending yang melewati batas waktu reservasi dan melepaskan stok.';

    public function handle(InventoryService $inventoryService, MidtransService $midtransService): int
    {
        $expiredOrders = Order::where('payment_status', Order::PAYMENT_PENDING)
            ->where('is_reservation_released', false)
            ->whereNotNull('reserved_until')
            ->where('reserved_until', '<=', now())
            ->get();

        $count = 0;

        foreach ($expiredOrders as $order) {
            $expiredNow = DB::transaction(function () use ($order, $inventoryService, &$count) {
                $locked = Order::lockForUpdate()->find($order->id);
                if (!$locked || $locked->payment_status !== Order::PAYMENT_PENDING) {
                    return false;
                }

                $prevPayment = $locked->payment_status;
                $prevFulfill = $locked->fulfillment_status;

                $locked->payment_status = Order::PAYMENT_EXPIRED;
                $locked->fulfillment_status = Order::FULFILL_CANCELLED;
                $locked->save();

                $inventoryService->releaseReservation($locked);

                OrderStatusHistory::create([
                    'order_id' => $locked->id,
                    'previous_payment_status' => $prevPayment,
                    'new_payment_status' => Order::PAYMENT_EXPIRED,
                    'previous_fulfillment_status' => $prevFulfill,
                    'new_fulfillment_status' => Order::FULFILL_CANCELLED,
                    'comment' => 'Pesanan kedaluwarsa otomatis setelah batas waktu reservasi berakhir.',
                ]);

                $count++;
                return true;
            });

            if ($expiredNow) {
                $midtransService->cancelTransaction($order);
            }
        }

        $this->info("Pesanan kedaluwarsa yang dilepaskan: {$count}");

        return self::SUCCESS;
    }
}
