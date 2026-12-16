<?php

namespace App\Notifications;

use App\Models\SosRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SosRequestCreatedNotification extends Notification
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
        $vulnerable = $this->sos->has_vulnerable ? ', ada kelompok rentan' : '';
        $event = $this->sos->disasterEvent?->name;

        return [
            'type' => 'sos_request_created',
            'sos_request_id' => $this->sos->id,
            'disaster_event_id' => $this->sos->disaster_event_id,
            'status' => $this->sos->status,
            'title' => 'SOS baru: '.$this->sos->help_type_label,
            'message' => $this->sos->people_count.' orang'.$vulnerable.'.'
                .($event ? ' Kejadian: '.$event.'.' : ' Belum terkait kejadian aktif.'),
        ];
    }
}
