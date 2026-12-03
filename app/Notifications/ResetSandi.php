<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email berisi link reset kata sandi. Token disimpan (dalam bentuk hash) di tabel password_reset_tokens
 * dan berlaku 60 menit (config/auth.php → passwords.users.expire).
 */
class ResetSandi extends Notification
{
    public function __construct(public string $token)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);

        return (new MailMessage)
            ->subject('Reset kata sandi ForeCash')
            ->greeting('Halo, '.$notifiable->name.'!')
            ->line('Kami menerima permintaan untuk mengganti kata sandi akun ForeCash kamu.')
            ->action('Buat kata sandi baru', $url)
            ->line('Link ini berlaku 60 menit.')
            ->line('Kalau kamu tidak merasa meminta reset, abaikan saja email ini. Kata sandimu tidak akan berubah.')
            ->salutation('Salam, Chip dari ForeCash');
    }
}
