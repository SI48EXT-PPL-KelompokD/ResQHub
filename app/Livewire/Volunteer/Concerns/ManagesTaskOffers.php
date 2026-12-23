<?php

namespace App\Livewire\Volunteer\Concerns;

use App\Models\TaskAssignment;
use App\Notifications\TaskOfferReceived;
use App\Services\TaskOfferService;
use App\Services\VolunteerRecommendationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

trait ManagesTaskOffers
{
    // Penolakan penawaran tugas
    public const DECLINE_REASONS = [
        'Jadwal bertabrakan dengan tugas lain',
        'Lokasi terlalu jauh dari domisili',
        'Sedang menangani tugas lain',
        'Keahlian tidak sesuai dengan kebutuhan',
        'Alasan pribadi',
    ];

    public bool $showDeclineModal = false;

    public ?int $declineAssignmentId = null;

    public string $declineReasonOption = '';

    public string $declineReasonOther = '';

    public string $declineTaskTitle = '';

    public function updatedSkillId(): void
    {
        // Pilihan relawan lama tidak lagi relevan saat keahlian berubah.
        $this->selectedProfiles = [];
    }

    public function updatedQuota(): void
    {
        if ($this->quota === '' || $this->quota === null) {
            return;
        }

        $this->quota = max(1, min(50, (int) $this->quota));

        if (count($this->selectedProfiles) > $this->quota) {
            $this->selectedProfiles = array_slice($this->selectedProfiles, 0, $this->quota);
        }
    }

    /**
     * Profil yang sudah punya penugasan pada tugas yang sedang diubah.
     * Mereka tidak boleh dipilih ulang agar status diterima/ditawarkan tidak turun.
     *
     * @return list<int>
     */
    private function assignedProfileIds(): array
    {
        if (! $this->editingId) {
            return [];
        }

        return DB::table('task_assignments')
            ->where('volunteer_task_id', $this->editingId)
            ->pluck('volunteer_profile_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function toggleProfile(int $profileId): void
    {
        if (in_array($profileId, $this->assignedProfileIds(), true)) {
            $this->notify('Relawan ini sudah ditawari atau menerima tugas ini. Gunakan tombol Tawar Ulang pada detail tugas bila perlu.', 'error');

            return;
        }

        if (in_array($profileId, $this->selectedProfiles, true)) {
            $this->selectedProfiles = array_values(array_diff($this->selectedProfiles, [$profileId]));

            return;
        }

        if (count($this->selectedProfiles) >= max(1, (int) $this->quota)) {
            $this->notify('Jumlah relawan yang dipilih tidak boleh melebihi kuota.', 'error');

            return;
        }

        $this->selectedProfiles[] = $profileId;
    }

    public function sendOffers(): void
    {
        if (! $this->isCoordinator()) {
            return;
        }

        $validated = $this->validateTaskForm(withSos: true);

        $task = app(TaskOfferService::class)->createWithOffers(
            $validated,
            $this->currentUser(),
            $this->selectedProfiles,
        );

        if (! $task) {
            $this->notify('Belum ada kejadian bencana aktif. Tugas tidak dapat dibuat.', 'error');

            return;
        }

        $offered = min(count($this->selectedProfiles), $validated['quota']);

        $this->notify($offered > 0
            ? "Tugas \"{$task->title}\" dibuat dan penawaran dikirim ke {$offered} relawan."
            : "Tugas \"{$task->title}\" berhasil dibuat.");

        $this->closePanel();
    }

    public function reoffer(int $assignmentId): void
    {
        if (! $this->isCoordinator()) {
            return;
        }

        $assignment = TaskAssignment::with('volunteerTask', 'volunteerProfile.user')->find($assignmentId);

        if (! $assignment) {
            return;
        }

        $task = $assignment->volunteerTask;

        $result = app(TaskOfferService::class)->reoffer($assignment);

        if ($result === 'inactive') {
            $this->notify('Penawaran hanya bisa dikirim ulang untuk tugas yang belum selesai.', 'error');

            return;
        }

        if ($result === 'unavailable') {
            $this->notify('Penawaran ini sudah aktif atau sudah selesai.', 'error');

            return;
        }

        if ($result === 'full') {
            $this->notify('Kuota tugas sudah penuh. Tambah kuota dulu sebelum menawar ulang.', 'error');

            return;
        }

        $volunteer = $assignment->volunteerProfile?->user;
        $volunteer?->notify(new TaskOfferReceived($task));

        $this->notify('Penawaran dikirim ulang ke '.($volunteer?->name ?? 'relawan').'.');
    }

    public function acceptOffer(int $assignmentId): void
    {
        $assignment = $this->ownAssignment($assignmentId);

        if (! $assignment || $assignment->status !== 'ditawarkan') {
            return;
        }

        $task = $assignment->volunteerTask;

        $result = app(TaskOfferService::class)->accept($assignment, (int) $this->currentUser()->volunteerProfile?->id);

        if ($result === 'inactive') {
            $this->notify('Tugas ini sudah dibatalkan atau selesai sehingga tidak dapat diterima.', 'error');

            return;
        }

        if ($result === 'full') {
            $this->notify('Kuota tugas sudah terpenuhi. Penawaran ini tidak dapat diterima.', 'error');

            return;
        }

        if ($result === 'accepted') {
            $this->notify("Penawaran tugas \"{$assignment->volunteerTask->title}\" diterima.");
        }
    }

    public function declineOffer(int $assignmentId): void
    {
        $assignment = $this->ownAssignment($assignmentId);

        if (! $assignment || $assignment->status !== 'ditawarkan') {
            return;
        }

        $this->resetValidation();
        $this->declineAssignmentId = $assignment->id;
        $this->declineTaskTitle = (string) $assignment->volunteerTask?->title;
        $this->declineReasonOption = '';
        $this->declineReasonOther = '';
        $this->showDeclineModal = true;
    }

    public function dismissDeclineModal(): void
    {
        $this->showDeclineModal = false;
        $this->declineAssignmentId = null;
        $this->declineTaskTitle = '';
        $this->declineReasonOption = '';
        $this->declineReasonOther = '';
    }

    public function submitDecline(): void
    {
        $this->validate([
            'declineReasonOption' => ['required', 'string'],
            'declineReasonOther' => ['required_if:declineReasonOption,lainnya', 'nullable', 'string', 'max:200'],
        ], [
            'declineReasonOption.required' => 'Alasan penolakan wajib dipilih.',
            'declineReasonOther.required_if' => 'Alasan penolakan wajib diisi.',
        ]);

        $assignment = $this->declineAssignmentId ? $this->ownAssignment($this->declineAssignmentId) : null;

        if (! $assignment || $assignment->status !== 'ditawarkan') {
            $this->dismissDeclineModal();
            $this->notify('Penawaran ini sudah tidak aktif.', 'error');

            return;
        }

        $reason = $this->declineReasonOption === 'lainnya'
            ? trim($this->declineReasonOther)
            : $this->declineReasonOption;

        $assignment->update(['status' => 'ditolak', 'reject_reason' => $reason]);

        $this->dismissDeclineModal();
        $this->notify('Penawaran tugas ditolak dengan alasan: '.$reason);
    }

    private function ownAssignment(int $assignmentId): ?TaskAssignment
    {
        $profileId = $this->currentUser()->volunteerProfile?->id;

        if (! $profileId) {
            return null;
        }

        return TaskAssignment::where('id', $assignmentId)
            ->where('volunteer_profile_id', $profileId)
            ->first();
    }

    public function recommendations(): array
    {
        if (! $this->skillId || ! $this->isCoordinator()) {
            return [];
        }

        return app(VolunteerRecommendationService::class)->candidates(
            (int) $this->skillId,
            $this->startAt ? Carbon::parse($this->startAt) : null,
            $this->endAt ? Carbon::parse($this->endAt) : null,
            is_numeric($this->lat) ? (float) $this->lat : null,
            is_numeric($this->lng) ? (float) $this->lng : null,
            $this->selectedProfiles,
            $this->editingId,
        );
    }

    public function offersForDetail(): array
    {
        if (! $this->detailId) {
            return [];
        }

        return app(TaskOfferService::class)->offersFor((int) $this->detailId);
    }

    public function myOfferStatus(int $taskId): ?string
    {
        $profileId = $this->currentUser()->volunteerProfile?->id;

        if (! $profileId) {
            return null;
        }

        return DB::table('task_assignments')
            ->where('volunteer_task_id', $taskId)
            ->where('volunteer_profile_id', $profileId)
            ->value('status');
    }
}
