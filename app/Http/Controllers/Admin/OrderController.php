<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Shipment;
use App\Services\InventoryService;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function __construct(
        protected MidtransService $midtransService,
        protected InventoryService $inventoryService
    ) {}

    public function index(Request $request)
    {
        $query = Order::with(['user', 'items.productVariant', 'payment', 'shipment']);

        if ($search = $request->input('q')) {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped) {
                $q->where('order_number', 'like', "%{$escaped}%")
                  ->orWhere('customer_name', 'like', "%{$escaped}%")
                  ->orWhere('customer_email', 'like', "%{$escaped}%")
                  ->orWhere('customer_phone', 'like', "%{$escaped}%");
            });
        }

        if ($paymentStatus = $request->input('payment_status')) {
            $query->where('payment_status', $paymentStatus);
        }

        if ($fulfillmentStatus = $request->input('fulfillment_status')) {
            $query->where('fulfillment_status', $fulfillmentStatus);
        }

        if ($startDate = $request->input('start_date')) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate = $request->input('end_date')) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $orders = $query->latest()->paginate(15)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        $order->load([
            'user',
            'warehouse',
            'items.productVariant.product',
            'payment',
            'payments',
            'shipment',
            'statusHistories.user'
        ]);

        return view('admin.orders.show', compact('order'));
    }

    public function updateFulfillment(Request $request, Order $order)
    {
        $validated = $request->validate([
            'fulfillment_status' => ['required', 'in:awaiting_processing,processing,shipped,completed,cancelled'],
            'courier_name' => ['nullable', 'string', 'max:100'],
            'tracking_number' => ['nullable', 'string', 'max:50'],
            'shipping_cost' => ['nullable', 'integer', 'min:0'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'tracking_number.max' => 'Nomor resi maksimal 50 karakter.',
            'shipping_cost.integer' => 'Biaya pengiriman harus berupa bilangan bulat.',
            'shipping_cost.min' => 'Biaya pengiriman minimal 0.',
        ]);

        $newFulfill = $validated['fulfillment_status'];
        $shouldCancelRemoteMidtrans = false;

        $errorMessage = DB::transaction(function () use ($order, $validated, $newFulfill, &$shouldCancelRemoteMidtrans) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            $prevPayment = $locked->payment_status;
            $prevFulfill = $locked->fulfillment_status;

            // Block progression to processing/shipped/completed if payment is not settled
            if ($newFulfill !== Order::FULFILL_CANCELLED && $locked->payment_status !== Order::PAYMENT_PAID) {
                return 'Perubahan status pemenuhan ditolak karena pembayaran pesanan ini belum berhasil (Lunas).';
            }

            // Enforce strict sequence: unpaid -> awaiting_processing -> processing -> shipped -> completed
            $allowedTransitions = [
                Order::FULFILL_UNPAID => [Order::FULFILL_CANCELLED],
                Order::FULFILL_AWAITING_PROCESSING => [Order::FULFILL_AWAITING_PROCESSING, Order::FULFILL_PROCESSING, Order::FULFILL_CANCELLED],
                Order::FULFILL_PROCESSING => [Order::FULFILL_PROCESSING, Order::FULFILL_SHIPPED, Order::FULFILL_CANCELLED],
                Order::FULFILL_SHIPPED => [Order::FULFILL_SHIPPED, Order::FULFILL_COMPLETED],
                Order::FULFILL_COMPLETED => [Order::FULFILL_COMPLETED],
                Order::FULFILL_CANCELLED => [Order::FULFILL_CANCELLED],
            ];

            $allowed = $allowedTransitions[$prevFulfill] ?? [];
            if (!in_array($newFulfill, $allowed, true)) {
                return "Urutan status tidak valid: tidak dapat mengubah status dari '{$locked->fulfillment_status_label}' ke '{$newFulfill}'.";
            }

            // Only recalculate total_amount while order payment is still pending; shipping_cost metadata may still be recorded by admin
            if (isset($validated['shipping_cost']) && $locked->payment_status === Order::PAYMENT_PENDING) {
                $locked->shipping_cost = (int) $validated['shipping_cost'];
                $locked->total_amount = max(0, (float) $locked->subtotal - (float) $locked->discount_amount + (int) $validated['shipping_cost']);
            } elseif (isset($validated['shipping_cost'])) {
                $locked->shipping_cost = (int) $validated['shipping_cost'];
            }

            $locked->fulfillment_status = $newFulfill;
            if (!empty($validated['admin_notes'])) {
                $locked->admin_notes = $validated['admin_notes'];
            }
            $locked->save();

            // Update or create shipment details
            if (!empty($validated['courier_name']) || !empty($validated['tracking_number'])) {
                $shipment = Shipment::firstOrNew(['order_id' => $locked->id]);
                $shipment->courier_name = $validated['courier_name'] ?? $locked->shipping_courier;
                if (!empty($validated['tracking_number'])) {
                    $shipment->tracking_number = strtoupper(trim($validated['tracking_number']));
                }

                if ($newFulfill === Order::FULFILL_SHIPPED && !$shipment->shipped_at) {
                    $shipment->status = 'in_transit';
                    $shipment->shipped_at = now();
                } elseif ($newFulfill === Order::FULFILL_COMPLETED) {
                    $shipment->status = 'delivered';
                    $shipment->delivered_at = now();
                }

                $shipment->save();
            }

            // If cancelled by admin: release reservation on unpaid orders or restore deducted stock & mark refunded on paid orders
            if ($newFulfill === Order::FULFILL_CANCELLED) {
                if ($locked->payment_status === Order::PAYMENT_PENDING) {
                    $locked->payment_status = Order::PAYMENT_CANCELLED;
                    $locked->save();
                    $shouldCancelRemoteMidtrans = true;

                    if (!$locked->is_stock_deducted) {
                        $this->inventoryService->releaseReservation($locked);
                    }
                } elseif ($locked->payment_status === Order::PAYMENT_PAID) {
                    $locked->payment_status = Order::PAYMENT_REFUNDED;
                    $locked->save();

                    if ($locked->is_stock_deducted) {
                        $this->inventoryService->restoreDeductedStock(
                            $locked,
                            Auth::user(),
                            "Pengembalian stok pembatalan pesanan lunas #{$locked->order_number}"
                        );
                    } elseif (!$locked->is_reservation_released) {
                        $this->inventoryService->releaseReservation($locked);
                    }
                }
            }

            OrderStatusHistory::create([
                'order_id' => $locked->id,
                'user_id' => Auth::id(),
                'previous_payment_status' => $prevPayment,
                'new_payment_status' => $locked->payment_status,
                'previous_fulfillment_status' => $prevFulfill,
                'new_fulfillment_status' => $newFulfill,
                'comment' => $validated['admin_notes'] ?? "Status pemenuhan pesanan diubah menjadi: {$locked->fulfillment_status_label}",
            ]);

            return null;
        });

        if ($errorMessage !== null) {
            return back()->withInput()->with('error', $errorMessage);
        }

        if ($shouldCancelRemoteMidtrans) {
            $this->midtransService->cancelTransaction($order);
        }

        $order->refresh();

        // If shipped, send shipment tracking email after DB transaction commits
        if ($newFulfill === Order::FULFILL_SHIPPED) {
            try {
                if (!empty($order->customer_email)) {
                    $order->load('shipment');
                    \Illuminate\Support\Facades\Notification::route('mail', $order->customer_email)
                        ->notify(new \App\Notifications\OrderShippedNotification($order));
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning("Gagal mengirim email resi pengiriman #{$order->order_number}: " . $e->getMessage());
            }
        }

        return back()->with('success', "Status pesanan #{$order->order_number} berhasil diperbarui.");
    }

    public function syncMidtrans(Order $order)
    {
        $result = $this->midtransService->syncTransactionStatus($order);

        if (($result['status'] ?? '') === 'error') {
            return back()->with('error', "Sinkronisasi Midtrans gagal: {$result['message']}");
        }

        return back()->with('success', "Status transaksi berhasil disinkronkan dengan Midtrans. Status saat ini: {$order->refresh()->payment_status_label}");
    }
}
