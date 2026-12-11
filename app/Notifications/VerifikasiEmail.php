<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Email konfirmasi alamat email setelah daftar (versi bahasa Indonesia).
 * Link bertanda tangan (signed URL) dan berlaku 60 menit.
 */
class VerifikasiEmail extends VerifyEmail
{
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Konfirmasi email akun ForeCash')
            ->greeting('Halo, '.$notifiable->name.'!')
            ->line('Terima kasih sudah daftar di ForeCash. Klik tombol di bawah untuk mengonfirmasi bahwa email ini milikmu.')
            ->action('Konfirmasi email', $this->verificationUrl($notifiable))
            ->line('Link ini berlaku 60 menit.')
            ->line('Kalau kamu tidak merasa mendaftar, abaikan saja email ini.')
            ->salutation('Salam, Chip dari ForeCash');
    }
}
