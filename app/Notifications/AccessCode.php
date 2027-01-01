<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccessCode extends Notification
{
    public function __construct(public readonly string $code) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode verifikasi SEMAPON')
            ->greeting('Verifikasi akses akun')
            ->line('Kode sekali pakai Anda: '.$this->code)
            ->line('Kode berlaku selama 5 menit. Jangan bagikan kode ini kepada siapa pun.')
            ->line('Jika Anda tidak meminta kode ini, abaikan email ini.');
    }
}
