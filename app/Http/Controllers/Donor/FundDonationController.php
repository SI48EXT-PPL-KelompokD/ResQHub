<?php

namespace App\Http\Controllers\Donor;

use App\Http\Requests\CancelFundDonationRequest;
use App\Http\Requests\StoreFundDonationRequest;
use App\Http\Requests\UpdateFundDonationRequest;
use App\Models\ActivityLog;
use App\Models\DisasterEvent;
use App\Models\DonationAccount;
use App\Models\FundDonation;
use App\Services\FundDonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FundDonationController
{
    public function __construct(private FundDonationService $service) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', FundDonation::class);

        $donations = FundDonation::query()
            ->with(['disasterEvent', 'donationAccount'])
            ->ownedBy($request->user())
            ->orderByDesc('id')
            ->paginate(10);

        $eventId = $request->integer('event')
            ?: ($donations->first()?->disaster_event_id ?? DisasterEvent::active()->value('id'));

        $eventSummary = $eventId
            ? $this->service->verifiedSummaryForEvent((int) $eventId)
            : ['total_amount' => 0.0, 'donor_count' => 0];

        return view('donor.fund-donations.index', [
            'donations' => $donations,
            'eventSummary' => $eventSummary,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', FundDonation::class);

        $events = DisasterEvent::query()
            ->active()
            ->orderByDesc('started_at')
            ->get();

        $selectedEventId = $request->integer('event') ?: ($events->first()?->id ?? 0);

        $accounts = DonationAccount::query()
            ->active()
            ->when($selectedEventId > 0, fn ($q) => $q->where('disaster_event_id', $selectedEventId))
            ->orderBy('bank_name')
            ->get();

        return view('donor.fund-donations.create', [
            'events' => $events,
            'selectedEventId' => $selectedEventId,
            'accounts' => $accounts,
        ]);
    }

    public function store(StoreFundDonationRequest $request): RedirectResponse
    {
        $donation = $this->service->create(
            $request->user(),
            $request->validated(),
            $request->file('proof'),
        );

        return redirect()
            ->route('donor.fund-donations.show', $donation)
            ->with('success', "Donasi dana {$donation->code} berhasil dikirim dan menunggu verifikasi.");
    }

    public function show(FundDonation $fundDonation): View
    {
        Gate::authorize('view', $fundDonation);

        $fundDonation->load(['disasterEvent', 'donationAccount', 'verifier']);

        $logs = ActivityLog::query()
            ->where('subject_type', FundDonation::class)
            ->where('subject_id', $fundDonation->id)
            ->oldest('id')
            ->get();

        return view('donor.fund-donations.show', [
            'donation' => $fundDonation,
            'logs' => $logs,
            'eventSummary' => $this->service->verifiedSummaryForEvent($fundDonation->disaster_event_id),
        ]);
    }

    public function edit(FundDonation $fundDonation): View
    {
        Gate::authorize('update', $fundDonation);

        $fundDonation->load(['disasterEvent', 'donationAccount']);

        return view('donor.fund-donations.edit', [
            'donation' => $fundDonation,
        ]);
    }

    public function update(UpdateFundDonationRequest $request, FundDonation $fundDonation): RedirectResponse
    {
        $this->service->update(
            $fundDonation,
            $request->user(),
            $request->validated(),
            $request->file('proof'),
        );

        return redirect()
            ->route('donor.fund-donations.show', $fundDonation)
            ->with('success', "Donasi dana {$fundDonation->code} berhasil diperbarui.");
    }

    public function destroy(CancelFundDonationRequest $request, FundDonation $fundDonation): RedirectResponse
    {
        $this->service->cancel(
            $fundDonation,
            $request->user(),
            $request->validated('cancel_reason'),
        );

        return redirect()
            ->route('donor.fund-donations.index')
            ->with('success', "Donasi dana {$fundDonation->code} dibatalkan.");
    }

    public function proof(FundDonation $fundDonation): StreamedResponse
    {
        Gate::authorize('view', $fundDonation);

        abort_unless(
            $fundDonation->proof_path && Storage::disk(FundDonationService::PROOF_DISK)->exists($fundDonation->proof_path),
            404,
        );

        return Storage::disk(FundDonationService::PROOF_DISK)->response($fundDonation->proof_path);
    }

    public function eventSummary(DisasterEvent $disasterEvent): JsonResponse
    {
        return response()->json([
            'disaster_event_id' => $disasterEvent->id,
            'disaster_event_name' => $disasterEvent->name,
            ...$this->service->verifiedSummaryForEvent($disasterEvent->id),
        ]);
    }
}
