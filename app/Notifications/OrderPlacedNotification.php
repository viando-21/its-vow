<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPlacedNotification extends Notification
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
        $mail = (new MailMessage)
            ->subject("Konfirmasi Pesanan #{$this->order->order_number} | Its Vow")
            ->greeting("Halo, {$this->order->customer_name}!")
            ->line("Terima kasih telah berbelanja di Its Vow. Pesanan Anda dengan nomor #{$this->order->order_number} telah berhasil dibuat.")
            ->line("Total Pembayaran: Rp " . number_format($this->order->total_amount, 0, ',', '.'))
            ->line("Metode Pengiriman: {$this->order->shipping_courier}")
            ->line("Alamat Tujuan: {$this->order->shipping_address}, {$this->order->shipping_city}, {$this->order->shipping_province}");

        if ($this->order->isPendingPayment()) {
            $mail->action('Selesaikan Pembayaran Sekarang', route('orders.payment', $this->order))
                 ->line('Mohon selesaikan pembayaran sebelum batas waktu reservasi stok berakhir.');
        } else {
            $mail->action('Lihat Detail Pesanan', route('orders.show', $this->order));
        }

        return $mail->salutation("Salam hangat,\nTim Its Vow");
    }
}
