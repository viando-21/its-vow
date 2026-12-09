<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;

class VerifyEmailNotification extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $verificationUrl = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject('Verifikasi Alamat Email Akun Anda | Its Vow')
            ->greeting('Halo, ' . $notifiable->name . '!')
            ->line('Terima kasih telah mendaftar di Its Vow Kids Apparel. Silakan klik tombol di bawah ini untuk memverifikasi alamat email Anda dan mengaktifkan akun secara penuh:')
            ->action('Verifikasi Alamat Email', $verificationUrl)
            ->line('Tautan verifikasi ini hanya berlaku selama 60 menit.')
            ->line('Jika Anda tidak merasa mendaftar di akun Its Vow, Anda dapat mengabaikan email ini.')
            ->salutation("Salam hangat,\nTim Its Vow");
    }

    protected function verificationUrl(object $notifiable): string
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(Config::get('auth.verification.expire', 60)),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ]
        );
    }
}
