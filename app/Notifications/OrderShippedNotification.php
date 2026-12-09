<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderShippedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Order $order
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $shipment = $this->order->shipment;
        $courier = $shipment?->courier_name ?? $this->order->shipping_courier;
        $trackingNumber = $shipment?->tracking_number ?? 'Segera Diperbarui';

        return (new MailMessage)
            ->subject("Pesanan Anda #{$this->order->order_number} Sedang Dalam Pengiriman | Its Vow")
            ->greeting("Halo, {$this->order->customer_name}!")
            ->line("Paket pesanan #{$this->order->order_number} telah diserahkan kepada pihak ekspedisi dan sedang dalam perjalanan menuju alamat Anda.")
            ->line("Ekspedisi: {$courier}")
            ->line("Nomor Resi / AWB: {$trackingNumber}")
            ->action('Lacak Pesanan Saya', route('orders.show', $this->order))
            ->line('Pastikan ada penerima di alamat tujuan saat kurir mengantarkan paket.')
            ->salutation("Salam hangat,\nTim Its Vow");
    }
}
