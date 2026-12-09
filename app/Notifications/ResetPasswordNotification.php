<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $token
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $resetUrl = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage)
            ->subject('Permintaan Reset Password Akun | Its Vow')
            ->greeting('Halo, ' . $notifiable->name . '!')
            ->line('Kami menerima permintaan untuk mereset kata sandi akun Its Vow Anda.')
            ->action('Reset Kata Sandi Sekarang', $resetUrl)
            ->line('Tautan reset kata sandi ini akan kedaluwarsa dalam waktu 60 menit.')
            ->line('Jika Anda tidak meminta perubahan kata sandi, amankan akun Anda atau abaikan email ini.')
            ->salutation("Salam hangat,\nTim Its Vow");
    }
}
