<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Dokter -> Farmasi: the dokter changed a resep farmasi already copied or submitted (EresepController
 * @setelahResepDokterBerubah). Shown by the farmasi notification popup (partials.farmasi-notif).
 */
class ResepDokterBerubahNotification extends Notification
{
    public $message;
    public $sender;
    public $visitationId;

    public function __construct($message, $sender, $visitationId = null)
    {
        $this->message = $message;
        $this->sender = $sender;
        $this->visitationId = $visitationId;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'kind' => 'resep_berubah',
            'multiline' => true,
            'title' => 'Dokter Mengubah Resep',
            'message' => $this->message . "\nDokter: " . $this->sender,
            'sender' => $this->sender,
            'visitation_id' => $this->visitationId,
        ];
    }
}
