<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Services\InventoryService;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    public function __construct(
        protected MidtransService $midtransService,
        protected InventoryService $inventoryService
    ) {}

    /**
     * List only the logged-in customer's own orders
     */
    public function index()
    {
        $orders = Order::with(['items.productVariant.product', 'payment'])
            ->where('user_id', Auth::id())
            ->latest()
            ->paginate(10);

        return view('shop.orders.index', compact('orders'));
    }

    /**
     * View specific order detail (Restricted to owner or admin)
     */
    public function show(Order $order)
    {
        $user = Auth::user();
        if ($order->user_id !== $user->id && !$user->isAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat pesanan ini.');
        }

        $order->load(['items.productVariant.product.primaryImage', 'payment', 'shipment', 'statusHistories.user']);

        return view('shop.orders.show', compact('order'));
    }

    /**
     * Dedicated Midtrans Snap payment gateway page
     */
    public function paymentPage(Order $order)
    {
        $user = Auth::user();
        if ($order->user_id !== $user->id && !$user->isAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk halaman pembayaran ini.');
        }

        $order->load(['items', 'payment']);
        $paymentError = null;

        // Check if Snap token exists or generate if missing
        if (!$order->payment || empty($order->payment->midtrans_snap_token)) {
            if ($order->isPendingPayment()) {
                try {
                    $this->midtransService->createSnapTransaction($order);
                    $order->load('payment');
                } catch (\Throwable $e) {
                    Log::error("Gagal memuat transaksi Midtrans pada halaman pembayaran #{$order->order_number}: {$e->getMessage()}");
                    $paymentError = 'Gagal menghubungkan ke gateway pembayaran Midtrans. Silakan muat ulang halaman ini atau coba beberapa saat lagi.';
                }
            }
        }

        $snapJsUrl = $this->midtransService->getSnapJsUrl();
        $clientKey = $this->midtransService->getClientKey();

        return view('shop.orders.payment', compact('order', 'snapJsUrl', 'clientKey', 'paymentError'));
    }

    /**
     * Check if payment has been updated via webhook or sync with Midtrans
     */
    public function checkStatus(Order $order)
    {
        $user = Auth::user();
        if ($order->user_id !== $user->id && !$user->isAdmin()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Re-check order status
        $order->refresh();

        return response()->json([
            'order_number' => $order->order_number,
            'payment_status' => $order->payment_status,
            'payment_status_label' => $order->payment_status_label,
            'fulfillment_status' => $order->fulfillment_status,
            'fulfillment_status_label' => $order->fulfillment_status_label,
            'is_paid' => $order->isPaid(),
        ]);
    }

    /**
     * Allow customer to cancel pending unpaid order
     */
    public function cancel(Order $order)
    {
        $user = Auth::user();
        if ($order->user_id !== $user->id && !$user->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $cancelled = DB::transaction(function () use ($order, $user) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);

            if (!$locked->isPendingPayment()) {
                return false;
            }

            $prevPayment = $locked->payment_status;
            $prevFulfill = $locked->fulfillment_status;

            $locked->payment_status = Order::PAYMENT_CANCELLED;
            $locked->fulfillment_status = Order::FULFILL_CANCELLED;
            $locked->save();

            // Release stock reservation safely
            $this->inventoryService->releaseReservation($locked);

            OrderStatusHistory::create([
                'order_id' => $locked->id,
                'user_id' => $user->id,
                'previous_payment_status' => $prevPayment,
                'new_payment_status' => Order::PAYMENT_CANCELLED,
                'previous_fulfillment_status' => $prevFulfill,
                'new_fulfillment_status' => Order::FULFILL_CANCELLED,
                'comment' => 'Pesanan dibatalkan secara manual oleh pelanggan.',
            ]);

            return true;
        });

        if (!$cancelled) {
            return back()->with('error', 'Pesanan ini tidak dapat dibatalkan karena statusnya sudah bukan menunggu pembayaran.');
        }

        $this->midtransService->cancelTransaction($order);

        return redirect()->route('orders.show', $order)
            ->with('info', 'Pesanan berhasil dibatalkan dan reservasi stok telah dilepaskan.');
    }
}
