<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Sent to Perawat, Pendaftaran, Farmasi and Lab when a dokter adds lab tests (ElabController@bulkUpdate).
 * Kasir gets it too when the hasil lab is ditunggu (the pasien goes back to the dokter before paying).
 * The message is multi-line (Pasien / Dokter / Pemeriksaan / Tanggal); see App\Support\ErmStaffNotifications.
 */
class LabPermintaanNotification extends Notification
{
    public $message;
    public $sender;
    public $visitationId;
    public $title;

    public function __construct($message, $sender, $visitationId = null, $title = 'Permintaan Lab Baru')
    {
        $this->message = $message;
        $this->sender = $sender;
        $this->visitationId = $visitationId;
        $this->title = $title;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'kind' => 'lab',
            'multiline' => true,
            'title' => $this->title,
            'message' => $this->message,
            'sender' => $this->sender,
            'visitation_id' => $this->visitationId,
        ];
    }
}
