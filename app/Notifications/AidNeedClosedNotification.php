<?php

namespace App\Notifications;

use App\Models\AidNeed;
use App\Models\GoodsDonation;
use Illuminate\Notifications\Notification;

class AidNeedClosedNotification extends Notification
{
    public function __construct(
        public AidNeed $aidNeed,
        public GoodsDonation $donation,
        public string $itemName,
        public string $shelterName,
        public string $closeReason,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'aid_need_closed',
            'aid_need_id' => $this->aidNeed->id,
            'goods_donation_id' => $this->donation->id,
            'code' => $this->donation->code,
            'message' => "Kebutuhan {$this->itemName} di {$this->shelterName} ditutup. "
                ."Janji {$this->donation->code} ({$this->donation->quantity}) tetap tercatat. "
                ."Alasan: {$this->closeReason}",
        ];
    }
}
