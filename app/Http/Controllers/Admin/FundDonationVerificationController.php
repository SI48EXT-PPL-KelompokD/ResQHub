<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FundDonationStatus;
use App\Http\Requests\VerifyFundDonationRequest;
use App\Models\ActivityLog;
use App\Models\DisasterEvent;
use App\Models\FundDonation;
use App\Services\FundDonationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FundDonationVerificationController
{
    public function __construct(private FundDonationService $service) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', FundDonation::class);

        $statusFilter = $request->string('status')->toString() ?: FundDonationStatus::MenungguVerifikasi->value;
        $eventId = $request->integer('disaster_event_id');

        $query = FundDonation::query()
            ->with(['donor', 'disasterEvent', 'donationAccount', 'verifier'])
            ->when($eventId > 0, fn ($q) => $q->forEvent($eventId))
            ->when(
                $statusFilter !== 'semua' && FundDonationStatus::tryFrom($statusFilter),
                fn ($q) => $q->where('status', $statusFilter),
            )
            ->orderByDesc('id');

        $donations = $query->paginate(15)->withQueryString();
        $events = DisasterEvent::query()->orderByDesc('started_at')->get();

        $pendingCount = FundDonation::query()
            ->when($eventId > 0, fn ($q) => $q->forEvent($eventId))
            ->withStatus(FundDonationStatus::MenungguVerifikasi)
            ->count();

        $verifiedTotal = (float) FundDonation::query()
            ->when($eventId > 0, fn ($q) => $q->forEvent($eventId))
            ->verified()
            ->sum('amount');

        return view('admin.fund-donations.index', [
            'donations' => $donations,
            'events' => $events,
            'statusFilter' => $statusFilter,
            'eventId' => $eventId,
            'pendingCount' => $pendingCount,
            'verifiedTotal' => $verifiedTotal,
        ]);
    }

    public function show(FundDonation $fundDonation): View
    {
        Gate::authorize('view', $fundDonation);

        $fundDonation->load(['donor', 'disasterEvent', 'donationAccount', 'verifier']);

        $logs = ActivityLog::query()
            ->where('subject_type', FundDonation::class)
            ->where('subject_id', $fundDonation->id)
            ->oldest('id')
            ->get();

        return view('admin.fund-donations.show', [
            'donation' => $fundDonation,
            'logs' => $logs,
        ]);
    }

    public function verify(VerifyFundDonationRequest $request, FundDonation $fundDonation): RedirectResponse
    {
        $decision = FundDonationStatus::from($request->validated('decision'));

        $this->service->review(
            $fundDonation,
            $request->user(),
            $decision,
            $request->validated('note'),
        );

        $label = $decision === FundDonationStatus::Terverifikasi ? 'diverifikasi' : 'ditolak';

        return redirect()
            ->route('admin.fund-donations.index')
            ->with('success', "Donasi dana {$fundDonation->code} berhasil {$label}.");
    }
}
