<?php

namespace App\Notifications;

use App\Models\SosRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SosStatusUpdatedNotification extends Notification
{
    use Queueable;

    public function __construct(public SosRequest $sos) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $completed = $this->sos->status === SosRequest::STATUS_COMPLETED;

        return [
            'type' => 'sos_status_updated',
            'sos_request_id' => $this->sos->id,
            'status' => $this->sos->status,
            'title' => $completed ? 'SOS Anda selesai ditangani' : 'SOS Anda sedang ditangani',
            'message' => 'Permintaan bantuan '.$this->sos->help_type_label.' kini berstatus '.$this->sos->status_label.'.',
        ];
    }
}
