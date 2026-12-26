<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\DatabaseMessage;
use Illuminate\Support\Facades\Auth;

class DokterToPerawatNotification extends Notification
{

    public $message;
    public $sender; // "dr. Nama - Klinik"; null = the logged-in user

    public function __construct($message, $sender = null)
    {
        $this->message = $message;
        $this->sender = $sender;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'title' => 'Pesan dari Dokter',
            'message' => $this->message,
            'sender' => $this->sender ?: Auth::user()->name,
        ];
    }
}
