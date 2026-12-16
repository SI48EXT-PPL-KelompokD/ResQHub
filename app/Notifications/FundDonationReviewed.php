<?php

namespace App\Notifications;

use App\Models\FundDonation;
use Illuminate\Notifications\Notification;

class FundDonationReviewed extends Notification
{
    public function __construct(
        public FundDonation $donation,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $amount = 'Rp'.number_format((float) $this->donation->amount, 0, ',', '.');
        $statusLabel = $this->donation->status->label();

        $message = $this->donation->isVerified()
            ? "Donasi dana {$this->donation->code} sebesar {$amount} telah {$statusLabel}."
            : "Donasi dana {$this->donation->code} sebesar {$amount} {$statusLabel}. Alasan: {$this->donation->note}";

        return [
            'type' => 'fund_donation_reviewed',
            'fund_donation_id' => $this->donation->id,
            'code' => $this->donation->code,
            'status' => $this->donation->status->value,
            'note' => $this->donation->note,
            'message' => $message,
        ];
    }
}
