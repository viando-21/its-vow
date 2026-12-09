<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentSuccessNotification extends Notification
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
        return (new MailMessage)
            ->subject("Pembayaran Berhasil untuk Pesanan #{$this->order->order_number} — It's Vow")
            ->greeting("Halo, {$this->order->customer_name}!")
            ->line("Kabar gembira! Pembayaran untuk pesanan #{$this->order->order_number} sebesar Rp " . number_format($this->order->total_amount, 0, ',', '.') . " telah berhasil diverifikasi oleh sistem.")
            ->line("Tim gudang kami sedang menyiapkan pakaian pesanan Anda dengan penuh perhatian dan kehati-hatian.")
            ->action('Cek Status Pesanan', route('orders.show', $this->order))
            ->line('Kami akan mengirimkan notifikasi lanjutan beserta nomor resi pelacakan saat paket telah diserahkan kepada pihak ekspedisi.')
            ->salutation("Salam hangat,\nTim It's Vow");
    }
}
