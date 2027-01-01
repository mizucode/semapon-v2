<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailChanged extends Notification
{
    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Alamat email SEMAPON berubah')
            ->greeting('Perubahan keamanan akun')
            ->line('Alamat email akun SEMAPON Anda telah diperbarui.')
            ->line('Jika Anda tidak melakukan perubahan ini, segera hubungi dukungan SEMAPON.');
    }
}
