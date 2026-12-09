<?php

namespace App\Http\Controllers\Donor;

use App\Models\DisasterEvent;
use App\Models\DonationAccount;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DonationAccountController
{
    public function index(Request $request): View
    {
        $eventId = $request->integer('event');

        $events = DisasterEvent::query()
            ->active()
            ->orderByDesc('started_at')
            ->get(['id', 'name']);

        $accounts = DonationAccount::query()
            ->active()
            ->with('disasterEvent')
            ->when($eventId > 0, fn ($q) => $q->where('disaster_event_id', $eventId))
            ->orderBy('disaster_event_id')
            ->orderBy('bank_name')
            ->get();

        return view('donor.donation-accounts.index', [
            'accounts' => $accounts,
            'events' => $events,
            'eventId' => $eventId,
        ]);
    }
}
