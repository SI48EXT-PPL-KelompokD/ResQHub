<?php

namespace App\Http\Controllers;

use App\Http\Requests\SosRequest\CancelSosRequestRequest;
use App\Http\Requests\SosRequest\StoreSosRequestRequest;
use App\Http\Requests\SosRequest\UpdateSosRequestRequest;
use App\Http\Requests\SosRequest\UpdateSosStatusRequest;
use App\Models\SosRequest;
use App\Services\SosRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SosRequestController extends Controller
{
    public function __construct(private readonly SosRequestService $service) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SosRequest::class);
        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::in(array_keys(SosRequest::statusLabels()))],
            'help_type' => ['nullable', 'string', Rule::in(SosRequest::HELP_TYPES)],
        ]);
        $user = $request->user();
        $requests = $user->isWarga()
            ? $this->service->listForRequester($user, $filters)
            : $this->service->listForCoordinator($user, $filters);

        return view('admin.sos.index', ['requests' => $requests->appends($filters), 'filters' => $filters]);
    }

    public function create(): View
    {
        Gate::authorize('create', SosRequest::class);

        return view('admin.sos.form', ['sos' => new SosRequest]);
    }

    public function store(StoreSosRequestRequest $request): RedirectResponse
    {
        $sos = $this->service->create($request->user(), $request->validated());

        return to_route('admin.sos.show', $sos)->with('success', 'Permintaan SOS berhasil dikirim.');
    }

    public function show(Request $request, SosRequest $sos): View
    {
        $sos = $this->service->show($request->user(), $sos);

        return view('admin.sos.show', ['sos' => $sos, 'history' => $this->service->history($sos)]);
    }

    public function edit(SosRequest $sos): View
    {
        Gate::authorize('update', $sos);

        return view('admin.sos.form', ['sos' => $sos]);
    }

    public function update(UpdateSosRequestRequest $request, SosRequest $sos): RedirectResponse
    {
        $this->service->update($request->user(), $sos, $request->validated());

        return to_route('admin.sos.show', $sos)->with('success', 'Permintaan SOS diperbarui.');
    }

    public function destroy(CancelSosRequestRequest $request, SosRequest $sos): RedirectResponse
    {
        $this->service->cancel($request->user(), $sos, $request->validated('cancel_reason'));

        return to_route('admin.sos.show', $sos)->with('success', 'Permintaan SOS dibatalkan.');
    }

    public function updateStatus(UpdateSosStatusRequest $request, SosRequest $sos): RedirectResponse
    {
        $this->service->updateStatus($request->user(), $sos, $request->validated('status'));

        return to_route('admin.sos.show', $sos)->with('success', 'Status penanganan SOS diperbarui.');
    }
}
