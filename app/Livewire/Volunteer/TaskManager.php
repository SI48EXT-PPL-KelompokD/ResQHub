<?php

namespace App\Livewire\Volunteer;

use App\Models\Skill;
use App\Models\TaskAssignment;
use App\Models\TaskReport;
use App\Models\User;
use App\Models\VolunteerProfile;
use App\Models\VolunteerTask;
use App\Notifications\TaskOfferReceived;
use App\Notifications\TaskReportSubmitted;
use App\Notifications\TaskUpdated;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
#[Title('Tugas Relawan')]
class TaskManager extends Component
{
    use WithFileUploads;

    public string $statusFilter = 'semua';

    public string $myStatusFilter = 'semua';

    public bool $showForm = false;

    public ?int $editingId = null;

    public ?int $detailId = null;

    // Form fields
    public ?int $sosRequestId = null;

    public string $title = '';

    public string $description = '';

    public ?int $skillId = null;

    public $quota = 1;

    public string $startAt = '';

    public string $endAt = '';

    public ?int $shelterId = null;

    public string $lat = '';

    public string $lng = '';

    public array $selectedProfiles = [];

    // Pembatalan tugas
    public const CANCEL_REASONS = [
        'Warga sudah dievakuasi tim SAR',
        'Kebutuhan sudah tertangani',
        'Posko sudah ditutup',
        'Jadwal bertabrakan dengan tugas lain',
        'Data tugas tidak valid',
    ];

    public bool $showCancelModal = false;

    public ?int $cancelTaskId = null;

    public ?string $cancelTaskTitle = null;

    public string $cancelReason = '';

    public string $cancelReasonOther = '';

    public ?string $notification = null;

    public string $notificationType = 'success';

    // Laporan pelaksanaan tugas
    public const REPORT_TYPES = [
        'checkin' => 'Check-in',
        'progres' => 'Progres',
        'selesai' => 'Selesai',
    ];

    public bool $showReportModal = false;

    public ?int $reportTaskId = null;

    public ?int $editingReportId = null;

    public string $reportType = 'progres';

    public string $reportNote = '';

    public $reportLat = '';

    public $reportLng = '';

    public array $reportPhotos = [];

    /** @var list<string> */
    public array $reportExistingPhotos = [];

    public bool $showDeleteReportModal = false;

    public ?int $deletingReportId = null;

    public string $deletingReportLabel = '';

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

    private function currentUser(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }

    public function mount(): void
    {
        if (! $this->currentUser()->canAccessModule('modul_g')) {
            abort(403, 'Akses Ditolak: halaman tugas hanya untuk koordinator, admin, dan relawan.');
        }

        $this->resetForm();

        if ($this->isCoordinator()) {
            $this->showForm = true;
        }

        $sosId = (int) request()->query('sos');

        if ($sosId > 0 && $this->isCoordinator()) {
            $this->showForm = true;
            $this->sosRequestId = $sosId;
            $this->prefillFromSos();
        }
    }

    public function isCoordinator(): bool
    {
        $user = $this->currentUser();

        return $user->isKoordinator() || $user->isAdmin();
    }

    public function setFilter(string $status): void
    {
        $this->statusFilter = in_array($status, ['semua', 'terbuka', 'berjalan', 'selesai'], true)
            ? $status
            : 'semua';
        $this->detailId = null;
    }

    public function setMyFilter(string $status): void
    {
        $this->myStatusFilter = in_array($status, ['semua', 'ditawarkan', 'berjalan', 'selesai'], true)
            ? $status
            : 'semua';
        $this->detailId = null;
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showForm = true;
        $this->detailId = null;
        $this->editingId = null;
    }

    public function openEdit(int $taskId): void
    {
        $task = VolunteerTask::findOrFail($taskId);

        if (! $this->isCoordinator()) {
            return;
        }

        if (! in_array($task->status, ['terbuka', 'berjalan'], true)) {
            $this->notify('Tugas yang sudah selesai tidak dapat diubah.', 'error');

            return;
        }

        $this->editingId = $task->id;
        $this->showForm = true;
        $this->detailId = null;
        $this->sosRequestId = $task->sos_request_id;
        $this->title = $task->title;
        $this->description = $task->description;
        $this->skillId = $task->skill_id;
        $this->quota = $task->quota;
        $this->startAt = $task->start_at->format('Y-m-d\TH:i');
        $this->endAt = $task->end_at->format('Y-m-d\TH:i');
        $this->shelterId = $task->shelter_id;
        $this->lat = (string) $task->lat;
        $this->lng = (string) $task->lng;
        $this->selectedProfiles = [];
    }

    public function openDetail(int $taskId): void
    {
        if (! $this->isCoordinator() && ! $this->myOfferStatus($taskId)) {
            $this->notify('Tugas ini bukan bagian dari penugasan Anda.', 'error');

            return;
        }

        $this->detailId = $taskId;
        $this->showForm = false;
        $this->editingId = null;
    }

    public function closePanel(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->detailId = null;
        $this->resetForm();
    }

    public function resetForm(): void
    {
        $this->sosRequestId = null;
        $this->title = '';
        $this->description = '';
        $this->skillId = null;
        $this->quota = 1;
        $this->startAt = Carbon::now()->addHour()->format('Y-m-d\TH:i');
        $this->endAt = Carbon::now()->addHours(3)->format('Y-m-d\TH:i');
        $this->shelterId = null;
        $this->lat = '';
        $this->lng = '';
        $this->selectedProfiles = [];
        $this->resetValidation();
    }

    public function updatedSosRequestId(): void
    {
        $this->prefillFromSos();
    }

    public function prefillFromSos(): void
    {
        if (! $this->sosRequestId) {
            return;
        }

        $sos = DB::table('sos_requests')
            ->join('users', 'sos_requests.requester_id', '=', 'users.id')
            ->where('sos_requests.id', $this->sosRequestId)
            ->select('sos_requests.*', 'users.name as requester_name')
            ->first();

        if (! $sos) {
            $this->sosRequestId = null;

            return;
        }

        if (! in_array($sos->status, ['baru', 'ditangani'], true)) {
            $this->sosRequestId = null;
            $this->notify('SOS ini sudah selesai dan tidak dapat dibuatkan tugas baru.', 'error');

            return;
        }

        $skillName = match ($sos->help_type) {
            'evakuasi' => 'Evakuasi',
            'medis' => 'Medis',
            'pangan' => 'Dapur Umum',
            default => null,
        };

        $this->skillId = $skillName
            ? Skill::where('name', 'like', '%'.$skillName.'%')->value('id')
            : $this->skillId;

        $this->title = ucfirst($sos->help_type).' '.$sos->requester_name.' ('.$sos->people_count.' orang)';
        $this->description = (string) $sos->note;
        $this->quota = max(1, (int) ceil($sos->people_count / 2));
        $this->lat = (string) $sos->lat;
        $this->lng = (string) $sos->lng;
        $this->shelterId = null;
    }

    public function updatedShelterId(): void
    {
        if (! $this->shelterId) {
            return;
        }

        $shelter = DB::table('shelters')->where('id', $this->shelterId)->first();

        if ($shelter) {
            $this->lat = (string) $shelter->lat;
            $this->lng = (string) $shelter->lng;
        }
    }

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

        $validated = $this->validate([
            'sosRequestId' => ['nullable', 'integer', 'exists:sos_requests,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'skillId' => ['required', 'integer', 'exists:skills,id'],
            'quota' => ['required', 'integer', 'min:1', 'max:50'],
            'startAt' => ['required', 'date'],
            'endAt' => ['required', 'date', 'after:startAt'],
            'shelterId' => ['nullable', 'integer', 'exists:shelters,id'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'title.required' => 'Judul tugas wajib diisi.',
            'description.required' => 'Deskripsi tugas wajib diisi.',
            'skillId.required' => 'Keahlian yang dibutuhkan wajib dipilih.',
            'quota.required' => 'Kuota relawan wajib diisi.',
            'quota.integer' => 'Kuota relawan harus berupa angka.',
            'quota.min' => 'Kuota relawan minimal 1 orang.',
            'quota.max' => 'Kuota relawan maksimal 50 orang.',
            'startAt.required' => 'Waktu mulai wajib diisi.',
            'endAt.after' => 'Waktu selesai harus setelah waktu mulai.',
            'lat.required' => 'Lokasi tugas wajib ditentukan.',
        ]);

        if ($validated['sosRequestId'] && ! DB::table('sos_requests')
            ->where('id', $validated['sosRequestId'])
            ->whereIn('status', ['baru', 'ditangani'])
            ->exists()) {
            $this->addError('sosRequestId', 'SOS ini sudah selesai dan tidak dapat dibuatkan tugas baru.');

            return;
        }

        $coordinator = $this->currentUser();
        $eventId = DB::table('disaster_events')->where('status', 'aktif')->value('id')
            ?? DB::table('disaster_events')->value('id');

        if (! $eventId) {
            $this->notify('Belum ada kejadian bencana aktif. Tugas tidak dapat dibuat.', 'error');

            return;
        }

        $task = DB::transaction(function () use ($validated, $coordinator, $eventId) {
            $task = VolunteerTask::create([
                'disaster_event_id' => $eventId,
                'shelter_id' => $validated['shelterId'] ?? null,
                'sos_request_id' => $validated['sosRequestId'] ?? null,
                'skill_id' => $validated['skillId'],
                'title' => $validated['title'],
                'description' => $validated['description'],
                'lat' => $validated['lat'],
                'lng' => $validated['lng'],
                'quota' => (int) $validated['quota'],
                'start_at' => $validated['startAt'],
                'end_at' => $validated['endAt'],
                'status' => 'terbuka',
                'created_by' => $coordinator->id,
            ]);

            $profiles = VolunteerProfile::with('user')
                ->whereIn('id', array_slice($this->selectedProfiles, 0, $validated['quota']))
                ->whereHas('skills', fn ($query) => $query->where('skills.id', $validated['skillId']))
                ->get();

            foreach ($profiles as $profile) {
                TaskAssignment::create([
                    'volunteer_task_id' => $task->id,
                    'volunteer_profile_id' => $profile->id,
                    'status' => 'ditawarkan',
                ]);

                $profile->user?->notify(new TaskOfferReceived($task));
            }

            if ($validated['sosRequestId']) {
                DB::table('sos_requests')
                    ->where('id', $validated['sosRequestId'])
                    ->update(['status' => 'ditangani', 'updated_at' => now()]);
            }

            return $task;
        });

        $offered = min(count($this->selectedProfiles), $validated['quota']);

        $this->notify($offered > 0
            ? "Tugas \"{$task->title}\" dibuat dan penawaran dikirim ke {$offered} relawan."
            : "Tugas \"{$task->title}\" berhasil dibuat.");

        $this->closePanel();
    }

    public function saveChanges(): void
    {
        if (! $this->isCoordinator() || ! $this->editingId) {
            return;
        }

        $task = VolunteerTask::findOrFail($this->editingId);

        if (! in_array($task->status, ['terbuka', 'berjalan'], true)) {
            $this->notify('Tugas yang sudah selesai tidak dapat diubah.', 'error');

            return;
        }

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'skillId' => ['required', 'integer', 'exists:skills,id'],
            'quota' => ['required', 'integer', 'min:1', 'max:50'],
            'startAt' => ['required', 'date'],
            'endAt' => ['required', 'date', 'after:startAt'],
            'shelterId' => ['nullable', 'integer', 'exists:shelters,id'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'title.required' => 'Judul tugas wajib diisi.',
            'description.required' => 'Deskripsi tugas wajib diisi.',
            'skillId.required' => 'Keahlian yang dibutuhkan wajib dipilih.',
            'quota.required' => 'Kuota relawan wajib diisi.',
            'quota.integer' => 'Kuota relawan harus berupa angka.',
            'quota.min' => 'Kuota relawan minimal 1 orang.',
            'quota.max' => 'Kuota relawan maksimal 50 orang.',
            'endAt.after' => 'Waktu selesai harus setelah waktu mulai.',
            'lat.required' => 'Lokasi tugas wajib ditentukan.',
        ]);

        $task->update([
            'shelter_id' => $validated['shelterId'] ?? null,
            'skill_id' => $validated['skillId'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'lat' => $validated['lat'],
            'lng' => $validated['lng'],
            'quota' => (int) $validated['quota'],
            'start_at' => $validated['startAt'],
            'end_at' => $validated['endAt'],
        ]);

        $task->assignments()
            ->whereIn('status', ['ditawarkan', 'diterima'])
            ->with('volunteerProfile.user')
            ->get()
            ->each(fn (TaskAssignment $assignment) => $assignment->volunteerProfile?->user?->notify(new TaskUpdated($task)));

        $offered = $this->sendOffersToSelected($task);

        $this->notify($offered > 0
            ? "Perubahan tugas \"{$task->title}\" disimpan, {$offered} penawaran baru dikirim, dan relawan yang ditugaskan diberi notifikasi."
            : "Perubahan tugas \"{$task->title}\" disimpan dan relawan yang ditugaskan diberi notifikasi.");

        $this->closePanel();
    }

    private function sendOffersToSelected(VolunteerTask $task): int
    {
        if (empty($this->selectedProfiles) || ! in_array($task->status, ['terbuka', 'berjalan'], true)) {
            return 0;
        }

        $taken = $task->assignments()
            ->whereIn('status', ['ditawarkan', 'diterima', 'selesai'])
            ->count();

        $remaining = max(0, $task->quota - $taken);

        if ($remaining === 0) {
            return 0;
        }

        $profiles = VolunteerProfile::with('user')
            ->whereIn('id', array_slice($this->selectedProfiles, 0, $remaining))
            ->whereNotIn('id', $this->assignedProfileIds())
            ->whereHas('skills', fn ($query) => $query->where('skills.id', $this->skillId))
            ->get();

        $sent = 0;

        foreach ($profiles as $profile) {
            $assignment = TaskAssignment::firstOrNew([
                'volunteer_task_id' => $task->id,
                'volunteer_profile_id' => $profile->id,
            ]);

            // Jangan turunkan penugasan yang sudah aktif menjadi "ditawarkan".
            if ($assignment->exists && $assignment->status !== 'ditolak') {
                continue;
            }

            $assignment->fill(['status' => 'ditawarkan', 'reject_reason' => null])->save();

            $profile->user?->notify(new TaskOfferReceived($task));

            $sent++;
        }

        return $sent;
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

        if (! $task || ! in_array($task->status, ['terbuka', 'berjalan'], true)) {
            $this->notify('Penawaran hanya bisa dikirim ulang untuk tugas yang belum selesai.', 'error');

            return;
        }

        if ($assignment->status !== 'ditolak') {
            $this->notify('Penawaran ini sudah aktif atau sudah selesai.', 'error');

            return;
        }

        $taken = $task->assignments()
            ->whereIn('status', ['ditawarkan', 'diterima', 'selesai'])
            ->count();

        if ($taken >= $task->quota) {
            $this->notify('Kuota tugas sudah penuh. Tambah kuota dulu sebelum menawar ulang.', 'error');

            return;
        }

        $assignment->update(['status' => 'ditawarkan', 'reject_reason' => null]);

        $volunteer = $assignment->volunteerProfile?->user;
        $volunteer?->notify(new TaskOfferReceived($task));

        $this->notify('Penawaran dikirim ulang ke '.($volunteer?->name ?? 'relawan').'.');
    }

    public function completeTask(int $taskId): void
    {
        if (! $this->isCoordinator()) {
            return;
        }

        $task = VolunteerTask::findOrFail($taskId);

        if ($task->status === 'selesai') {
            $this->notify('Tugas ini sudah selesai.', 'error');

            return;
        }

        if (! in_array($task->status, ['terbuka', 'berjalan'], true)) {
            $this->notify('Tugas yang dibatalkan tidak dapat diselesaikan.', 'error');

            return;
        }

        $accepted = $task->assignments()->where('status', 'diterima')->count();

        if ($accepted === 0) {
            $this->notify('Belum ada relawan yang menerima tugas ini. Kirim penawaran dulu.', 'error');

            return;
        }

        DB::transaction(function () use ($task) {
            $task->assignments()
                ->where('status', 'diterima')
                ->update(['status' => 'selesai', 'updated_at' => now()]);

            $task->assignments()
                ->where('status', 'ditawarkan')
                ->update([
                    'status' => 'ditolak',
                    'reject_reason' => 'Tugas sudah diselesaikan.',
                    'updated_at' => now(),
                ]);

            $task->update(['status' => 'selesai']);

            // Tutup SOS terkait bila tidak ada tugas lain yang masih aktif,
            // agar SOS selesai tidak muncul lagi di pilihan buat tugas.
            if ($task->sos_request_id) {
                $otherOpenTask = VolunteerTask::query()
                    ->where('sos_request_id', $task->sos_request_id)
                    ->whereIn('status', ['terbuka', 'berjalan'])
                    ->exists();

                if (! $otherOpenTask) {
                    DB::table('sos_requests')
                        ->where('id', $task->sos_request_id)
                        ->update(['status' => 'selesai', 'updated_at' => now()]);
                }
            }

            $task->assignments()
                ->where('status', 'selesai')
                ->with('volunteerProfile.user')
                ->get()
                ->each(fn (TaskAssignment $assignment) => $assignment->volunteerProfile?->user?->notify(new TaskUpdated($task)));
        });

        $this->notify("Tugas \"{$task->title}\" ditandai selesai dan {$accepted} relawan menerima notifikasi.");
        $this->detailId = $task->id;
    }

    public function requestCancel(int $taskId): void
    {
        if (! $this->isCoordinator()) {
            return;
        }

        $task = VolunteerTask::find($taskId);

        if (! $task || $task->status !== 'terbuka') {
            $this->notify('Hanya tugas yang belum berjalan yang dapat dibatalkan.', 'error');

            return;
        }

        $this->cancelTaskId = $task->id;
        $this->cancelTaskTitle = $task->title;
        $this->cancelReason = '';
        $this->cancelReasonOther = '';
        $this->showCancelModal = true;
        $this->resetValidation();
    }

    public function dismissCancelModal(): void
    {
        $this->showCancelModal = false;
        $this->cancelTaskId = null;
        $this->cancelTaskTitle = null;
        $this->cancelReason = '';
        $this->cancelReasonOther = '';
        $this->resetValidation();
    }

    public function cancelTask(int $taskId): void
    {
        if (! $this->isCoordinator()) {
            return;
        }

        if ($this->cancelTaskId !== $taskId) {
            $this->requestCancel($taskId);

            return;
        }

        $this->validate([
            'cancelReason' => ['required', 'string', 'in:'.implode(',', self::CANCEL_REASONS).',lainnya'],
            'cancelReasonOther' => ['nullable', 'string', 'min:5', 'max:200', 'required_if:cancelReason,lainnya'],
        ], [
            'cancelReason.required' => 'Alasan pembatalan wajib dipilih.',
            'cancelReason.in' => 'Alasan pembatalan tidak valid.',
            'cancelReasonOther.required_if' => 'Tulis alasan pembatalan lainnya.',
            'cancelReasonOther.min' => 'Alasan pembatalan minimal 5 karakter.',
            'cancelReasonOther.max' => 'Alasan pembatalan maksimal 200 karakter.',
        ]);

        $task = VolunteerTask::findOrFail($taskId);

        if ($task->status !== 'terbuka') {
            $this->notify('Tugas yang sudah berjalan atau selesai tidak dapat dibatalkan.', 'error');
            $this->dismissCancelModal();

            return;
        }

        $reason = $this->cancelReason === 'lainnya'
            ? trim($this->cancelReasonOther)
            : trim($this->cancelReason);

        if ($reason === '') {
            $this->addError('cancelReason', 'Alasan pembatalan wajib dipilih.');

            return;
        }

        DB::transaction(function () use ($task, $reason) {
            $fresh = VolunteerTask::whereKey($task->id)->first();

            if (! $fresh || $fresh->status !== 'terbuka') {
                return;
            }

            $fresh->update([
                'status' => 'dibatalkan',
                'cancel_reason' => $reason,
            ]);

            $assignments = $fresh->assignments()
                ->with('volunteerProfile.user')
                ->get();

            foreach ($assignments as $assignment) {
                if (! in_array($assignment->status, ['ditawarkan', 'diterima'], true)) {
                    continue;
                }

                $assignment->update([
                    'status' => 'ditolak',
                    'reject_reason' => 'Tugas dibatalkan: '.$reason,
                ]);
            }

            $assignments
                ->each(fn (TaskAssignment $assignment) => $assignment->volunteerProfile?->user?->notify(new TaskUpdated($fresh)));
        });

        $this->dismissCancelModal();
        $this->notify("Tugas \"{$task->title}\" dibatalkan. Seluruh penawaran ikut dibatalkan dan relawan menerima notifikasi.");
        $this->closePanel();
    }

    public function acceptOffer(int $assignmentId): void
    {
        $assignment = $this->ownAssignment($assignmentId);

        if (! $assignment || $assignment->status !== 'ditawarkan') {
            return;
        }

        $task = $assignment->volunteerTask;

        if (! $task || ! in_array($task->status, ['terbuka', 'berjalan'], true)) {
            $assignment->update([
                'status' => 'ditolak',
                'reject_reason' => 'Tugas sudah tidak aktif.',
            ]);

            $this->notify('Tugas ini sudah dibatalkan atau selesai sehingga tidak dapat diterima.', 'error');

            return;
        }

        $assignment->update(['status' => 'diterima']);

        $accepted = $task->assignments()->whereIn('status', ['diterima', 'selesai'])->count();

        if ($accepted >= $task->quota) {
            $task->update(['status' => 'berjalan']);
        }

        $this->notify("Penawaran tugas \"{$task->title}\" diterima.");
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

    public function openReportModal(int $taskId, string $type = 'checkin'): void
    {
        $assignment = $this->myAssignmentForTask($taskId);

        if (! $assignment || $assignment->status !== 'diterima') {
            $this->notify('Laporan hanya dapat dibuat setelah Anda menerima tawaran tugas.', 'error');

            return;
        }

        $this->resetValidation();
        $this->showReportModal = true;
        $this->editingReportId = null;
        $this->reportTaskId = $taskId;
        $this->reportType = array_key_exists($type, self::REPORT_TYPES) ? $type : 'progres';
        $this->reportNote = '';
        $this->reportLat = '';
        $this->reportLng = '';
        $this->reportPhotos = [];
        $this->reportExistingPhotos = [];
    }

    public function editReport(int $reportId): void
    {
        $report = $this->ownReport($reportId);

        if (! $report) {
            return;
        }

        if ($report->isConfirmed()) {
            $this->notify('Laporan yang sudah dikonfirmasi koordinator tidak dapat diubah.', 'error');

            return;
        }

        $this->resetValidation();
        $this->showReportModal = true;
        $this->editingReportId = $report->id;
        $this->reportTaskId = $report->assignment?->volunteer_task_id;
        $this->reportType = $report->type;
        $this->reportNote = (string) $report->note;
        $this->reportLat = $report->lat !== null ? (string) $report->lat : '';
        $this->reportLng = $report->lng !== null ? (string) $report->lng : '';
        $this->reportPhotos = [];
        $this->reportExistingPhotos = array_values(array_filter(
            $report->photoPaths(),
            fn (string $path) => Storage::disk('public')->exists($path)
        ));
    }

    public function removeExistingReportPhoto(string $path): void
    {
        $this->reportExistingPhotos = array_values(array_filter(
            $this->reportExistingPhotos,
            fn (string $existing) => $existing !== $path
        ));
    }

    public function removeNewReportPhoto(int $index): void
    {
        if (array_key_exists($index, $this->reportPhotos)) {
            unset($this->reportPhotos[$index]);
            $this->reportPhotos = array_values($this->reportPhotos);
        }
    }

    public function closeReportModal(): void
    {
        $this->showReportModal = false;
        $this->editingReportId = null;
        $this->reportTaskId = null;
        $this->reportNote = '';
        $this->reportLat = '';
        $this->reportLng = '';
        $this->reportPhotos = [];
        $this->reportExistingPhotos = [];
        $this->resetValidation();
    }

    public function saveReport(): void
    {
        $assignment = $this->reportTaskId ? $this->myAssignmentForTask($this->reportTaskId) : null;

        if (! $assignment || $assignment->status !== 'diterima') {
            $this->notify('Laporan hanya dapat dibuat untuk tugas yang sudah Anda terima.', 'error');

            return;
        }

        $task = $assignment->volunteerTask;

        if (! $task || ! in_array($task->status, ['terbuka', 'berjalan'], true)) {
            $this->notify('Tugas ini sudah tidak aktif sehingga laporan tidak dapat dikirim.', 'error');

            return;
        }

        $this->validateReport();

        $lat = is_numeric($this->reportLat) ? (float) $this->reportLat : (float) $task->lat;
        $lng = is_numeric($this->reportLng) ? (float) $this->reportLng : (float) $task->lng;

        $paths = [];

        foreach ($this->reportPhotos as $photo) {
            $paths[] = $photo->store('tasks', 'public');
        }

        $report = TaskReport::create([
            'task_assignment_id' => $assignment->id,
            'type' => $this->reportType,
            'lat' => $lat,
            'lng' => $lng,
            'note' => trim($this->reportNote) !== '' ? trim($this->reportNote) : null,
            'photo_path' => $paths[0] ?? null,
            'photo_paths' => $paths !== [] ? $paths : null,
        ]);

        if ($this->reportType === 'selesai') {
            $assignment->update(['status' => 'selesai']);
        }

        $this->notifyReportCoordinators($report);

        $distance = $report->distanceFromTaskMeters();
        $warning = $this->reportType === 'checkin' && $distance !== null && $distance > 1000;

        $this->closeReportModal();

        if ($warning) {
            $this->notify('Check-in tersimpan. Perhatian: lokasi Anda sekitar '.$this->formatDistance($distance).' dari titik tugas (lebih dari 1 km).', 'warning');
        } else {
            $this->notify('Laporan '.$report->typeLabel().' berhasil dikirim dan menunggu konfirmasi koordinator.');
        }
    }

    public function updateReport(): void
    {
        $report = $this->editingReportId ? $this->ownReport($this->editingReportId) : null;

        if (! $report) {
            $this->notify('Laporan tidak ditemukan.', 'error');

            return;
        }

        if ($report->isConfirmed()) {
            $this->notify('Laporan yang sudah dikonfirmasi koordinator tidak dapat diubah.', 'error');

            return;
        }

        $this->validateReport();

        $task = $report->assignment?->volunteerTask;
        $lat = is_numeric($this->reportLat) ? (float) $this->reportLat : (float) ($task?->lat ?? $report->lat);
        $lng = is_numeric($this->reportLng) ? (float) $this->reportLng : (float) ($task?->lng ?? $report->lng);

        $previousPaths = $report->photoPaths();
        $keptPaths = array_values(array_intersect($previousPaths, $this->reportExistingPhotos));
        $newPaths = [];

        foreach ($this->reportPhotos as $photo) {
            $newPaths[] = $photo->store('tasks', 'public');
        }

        $paths = array_values(array_merge($keptPaths, $newPaths));

        $report->update([
            'type' => $this->reportType,
            'lat' => $lat,
            'lng' => $lng,
            'note' => trim($this->reportNote) !== '' ? trim($this->reportNote) : null,
            'photo_path' => $paths[0] ?? null,
            'photo_paths' => $paths !== [] ? $paths : null,
        ]);

        foreach (array_diff($previousPaths, $paths) as $removedPath) {
            Storage::disk('public')->delete($removedPath);
        }

        if ($this->reportType === 'selesai') {
            $report->assignment?->update(['status' => 'selesai']);
        } elseif ($report->assignment?->status === 'selesai') {
            $report->assignment?->update(['status' => 'diterima']);
        }

        $this->closeReportModal();
        $this->notify('Laporan '.$report->typeLabel().' berhasil diperbarui.');
    }

    public function requestDeleteReport(int $reportId): void
    {
        $report = $this->ownReport($reportId);

        if (! $report) {
            return;
        }

        if ($report->isConfirmed()) {
            $this->notify('Laporan yang sudah dikonfirmasi koordinator tidak dapat dihapus.', 'error');

            return;
        }

        $this->deletingReportId = $report->id;
        $this->deletingReportLabel = $report->typeLabel().' · '.$report->created_at?->format('H.i');
        $this->showDeleteReportModal = true;
    }

    public function dismissDeleteReportModal(): void
    {
        $this->showDeleteReportModal = false;
        $this->deletingReportId = null;
        $this->deletingReportLabel = '';
    }

    public function confirmDeleteReport(): void
    {
        if (! $this->deletingReportId) {
            return;
        }

        $this->deleteReport($this->deletingReportId);
        $this->dismissDeleteReportModal();
    }

    public function deleteReport(int $reportId): void
    {
        $report = $this->ownReport($reportId);

        if (! $report) {
            return;
        }

        if ($report->isConfirmed()) {
            $this->notify('Laporan yang sudah dikonfirmasi koordinator tidak dapat dihapus.', 'error');

            return;
        }

        foreach ($report->photoPaths() as $photoPath) {
            Storage::disk('public')->delete($photoPath);
        }

        if ($report->type === 'selesai') {
            $report->assignment?->update(['status' => 'diterima']);
        }

        $typeLabel = $report->typeLabel();
        $report->delete();

        $this->notify('Laporan '.$typeLabel.' berhasil dihapus.');
    }

    public function confirmReport(int $reportId): void
    {
        if (! $this->isCoordinator()) {
            return;
        }

        $report = TaskReport::find($reportId);

        if (! $report) {
            return;
        }

        if ($report->isConfirmed()) {
            $this->notify('Laporan ini sudah dikonfirmasi.', 'error');

            return;
        }

        $report->update(['confirmed_at' => now()]);

        $task = $report->assignment?->volunteerTask;

        if ($task && $this->finalizeTaskFromReports($task)) {
            $this->detailId = $task->id;
            $this->notify("Laporan {$report->typeLabel()} dikonfirmasi. Seluruh relawan sudah menyelesaikan tugas, status tugas \"{$task->title}\" menjadi Selesai.");

            return;
        }

        $this->notify('Laporan '.$report->typeLabel().' dikonfirmasi.');
    }

    /**
     * Tugas selesai otomatis bila setiap relawan yang menerima tugas sudah
     * mengirim laporan selesai dan laporannya dikonfirmasi koordinator.
     */
    private function allDoneReportsConfirmed(VolunteerTask $task): bool
    {
        $assignments = $task->assignments()
            ->whereIn('status', ['diterima', 'selesai'])
            ->get();

        if ($assignments->isEmpty()) {
            return false;
        }

        return $assignments->every(
            fn (TaskAssignment $assignment) => $assignment->reports()
                ->where('type', 'selesai')
                ->whereNotNull('confirmed_at')
                ->exists()
        );
    }

    private function finalizeTaskFromReports(VolunteerTask $task): bool
    {
        if (! in_array($task->status, ['terbuka', 'berjalan'], true) || ! $this->allDoneReportsConfirmed($task)) {
            return false;
        }

        DB::transaction(function () use ($task) {
            $task->assignments()
                ->where('status', 'diterima')
                ->update(['status' => 'selesai', 'updated_at' => now()]);

            $task->assignments()
                ->where('status', 'ditawarkan')
                ->update([
                    'status' => 'ditolak',
                    'reject_reason' => 'Tugas sudah diselesaikan.',
                    'updated_at' => now(),
                ]);

            $task->update(['status' => 'selesai']);

            // SOS asal ikut selesai bila tidak ada tugas lain yang masih aktif.
            if ($task->sos_request_id) {
                $otherOpenTask = VolunteerTask::query()
                    ->where('sos_request_id', $task->sos_request_id)
                    ->whereIn('status', ['terbuka', 'berjalan'])
                    ->exists();

                if (! $otherOpenTask) {
                    DB::table('sos_requests')
                        ->where('id', $task->sos_request_id)
                        ->update(['status' => 'selesai', 'updated_at' => now()]);
                }
            }

            $task->assignments()
                ->where('status', 'selesai')
                ->with('volunteerProfile.user')
                ->get()
                ->each(fn (TaskAssignment $assignment) => $assignment->volunteerProfile?->user?->notify(new TaskUpdated($task)));
        });

        return true;
    }

    private function validateReport(): void
    {
        $this->reportLat = $this->reportLat === '' ? null : $this->reportLat;
        $this->reportLng = $this->reportLng === '' ? null : $this->reportLng;

        $remainingSlots = max(0, 3 - count($this->reportExistingPhotos));

        $rules = [
            'reportType' => ['required', Rule::in(array_keys(self::REPORT_TYPES))],
            'reportNote' => [in_array($this->reportType, ['progres', 'selesai'], true) ? 'required' : 'nullable', 'string', 'max:1000'],
            'reportLat' => ['nullable', 'numeric', 'between:-90,90'],
            'reportLng' => ['nullable', 'numeric', 'between:-180,180'],
            'reportPhotos' => ['array', 'max:'.$remainingSlots],
            'reportPhotos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        $this->validate($rules, [
            'reportType.required' => 'Jenis laporan wajib dipilih.',
            'reportNote.required' => 'Catatan laporan wajib diisi untuk progres atau selesai.',
            'reportPhotos.max' => 'Foto maksimal 3.',
            'reportPhotos.*.image' => 'Foto harus berupa gambar.',
            'reportPhotos.*.max' => 'Ukuran setiap foto maksimal 2 MB.',
        ]);
    }

    private function ownReport(int $reportId): ?TaskReport
    {
        $profileId = $this->currentUser()->volunteerProfile?->id;

        if (! $profileId) {
            return null;
        }

        return TaskReport::with('assignment.volunteerTask')
            ->where('id', $reportId)
            ->whereHas('assignment', fn ($query) => $query->where('volunteer_profile_id', $profileId))
            ->first();
    }

    private function myAssignmentForTask(int $taskId): ?TaskAssignment
    {
        $profileId = $this->currentUser()->volunteerProfile?->id;

        if (! $profileId) {
            return null;
        }

        return TaskAssignment::with('volunteerTask')
            ->where('volunteer_task_id', $taskId)
            ->where('volunteer_profile_id', $profileId)
            ->first();
    }

    private function notifyReportCoordinators(TaskReport $report): void
    {
        $task = $report->assignment?->volunteerTask;

        $recipients = $task && $task->created_by
            ? User::whereKey($task->created_by)->get()
            : User::whereIn('role', ['koordinator', 'admin'])->get();

        $recipients->each(fn (User $user) => $user->notify(new TaskReportSubmitted($report)));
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

    public function tasks()
    {
        $query = DB::table('volunteer_tasks')
            ->leftJoin('skills', 'volunteer_tasks.skill_id', '=', 'skills.id')
            ->select('volunteer_tasks.*', 'skills.name as skill_name')
            ->selectSub(
                DB::table('task_assignments')
                    ->selectRaw('count(*)')
                    ->whereColumn('task_assignments.volunteer_task_id', 'volunteer_tasks.id')
                    ->whereIn('status', ['ditawarkan', 'diterima', 'selesai']),
                'taken'
            );

        if ($this->isCoordinator()) {
            if ($this->statusFilter !== 'semua') {
                $query->where('volunteer_tasks.status', $this->statusFilter);
            }
        } else {
            $profileId = $this->currentUser()->volunteerProfile?->id;
            $myStatus = match ($this->myStatusFilter) {
                'berjalan' => 'diterima',
                'ditawarkan', 'selesai' => $this->myStatusFilter,
                default => null,
            };

            $query->whereExists(function ($sub) use ($profileId, $myStatus) {
                $sub->selectRaw('1')
                    ->from('task_assignments')
                    ->whereColumn('task_assignments.volunteer_task_id', 'volunteer_tasks.id')
                    ->where('task_assignments.volunteer_profile_id', $profileId ?? 0);

                if ($myStatus !== null) {
                    $sub->where('task_assignments.status', $myStatus);
                }
            });
        }

        return $query
            ->orderByRaw("CASE volunteer_tasks.status WHEN 'terbuka' THEN 1 WHEN 'berjalan' THEN 2 WHEN 'selesai' THEN 3 ELSE 4 END")
            ->orderByDesc('volunteer_tasks.start_at')
            ->get();
    }

    public function statusCounts(): array
    {
        $rows = DB::table('volunteer_tasks')
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return [
            'semua' => array_sum($rows),
            'terbuka' => $rows['terbuka'] ?? 0,
            'berjalan' => $rows['berjalan'] ?? 0,
            'selesai' => $rows['selesai'] ?? 0,
        ];
    }

    public function myStatusCounts(): array
    {
        $profileId = $this->currentUser()->volunteerProfile?->id;

        $rows = $profileId
            ? DB::table('task_assignments')
                ->where('volunteer_profile_id', $profileId)
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all()
            : [];

        return [
            'semua' => array_sum($rows),
            'ditawarkan' => $rows['ditawarkan'] ?? 0,
            'berjalan' => $rows['diterima'] ?? 0,
            'selesai' => $rows['selesai'] ?? 0,
        ];
    }

    /**
     * Linimasa laporan pelaksanaan. Relawan hanya melihat laporannya sendiri,
     * koordinator melihat seluruh laporan relawan pada tugas tersebut.
     *
     * @return Collection<int, TaskReport>
     */
    public function taskReports(int $taskId)
    {
        $query = TaskReport::with(['assignment.volunteerProfile.user'])
            ->whereHas('assignment', fn ($query) => $query->where('volunteer_task_id', $taskId))
            ->orderBy('created_at')
            ->orderBy('id');

        if (! $this->isCoordinator()) {
            $profileId = $this->currentUser()->volunteerProfile?->id;
            $query->whereHas('assignment', fn ($query) => $query->where('volunteer_profile_id', $profileId ?? 0));
        }

        return $query->get();
    }

    public function reportDistanceMeters(): ?float
    {
        if (! $this->reportTaskId || ! is_numeric($this->reportLat) || ! is_numeric($this->reportLng)) {
            return null;
        }

        $task = VolunteerTask::find($this->reportTaskId);

        if (! $task || $task->lat === null || $task->lng === null) {
            return null;
        }

        return $this->distanceBetweenMeters(
            (float) $this->reportLat,
            (float) $this->reportLng,
            (float) $task->lat,
            (float) $task->lng,
        );
    }

    public function recommendations(): array
    {
        if (! $this->skillId || ! $this->isCoordinator()) {
            return [];
        }

        $start = $this->startAt ? Carbon::parse($this->startAt) : null;
        $end = $this->endAt ? Carbon::parse($this->endAt) : null;

        $assignedProfileIds = $this->assignedProfileIds();

        $profiles = VolunteerProfile::with(['user', 'skills'])
            ->where('availability', 'siap')
            ->whereHas('skills', fn ($query) => $query->where('skills.id', $this->skillId))
            ->get()
            ->filter(fn (VolunteerProfile $profile) => $profile->user
                && $profile->user->is_active
                && ! in_array($profile->id, $assignedProfileIds, true));

        $rows = [];

        foreach ($profiles as $profile) {
            $activeCount = DB::table('task_assignments')
                ->join('volunteer_tasks', 'volunteer_tasks.id', '=', 'task_assignments.volunteer_task_id')
                ->where('task_assignments.volunteer_profile_id', $profile->id)
                ->whereIn('task_assignments.status', ['ditawarkan', 'diterima'])
                ->whereIn('volunteer_tasks.status', ['terbuka', 'berjalan'])
                ->count();

            $conflict = $start && $end && DB::table('task_assignments')
                ->join('volunteer_tasks', 'volunteer_tasks.id', '=', 'task_assignments.volunteer_task_id')
                ->where('task_assignments.volunteer_profile_id', $profile->id)
                ->whereIn('task_assignments.status', ['ditawarkan', 'diterima'])
                ->whereIn('volunteer_tasks.status', ['terbuka', 'berjalan'])
                ->when($this->editingId, fn ($query) => $query->where('volunteer_tasks.id', '!=', $this->editingId))
                ->where('volunteer_tasks.start_at', '<', $end)
                ->where('volunteer_tasks.end_at', '>', $start)
                ->exists();

            if ($conflict) {
                continue;
            }

            $rows[] = [
                'profile_id' => $profile->id,
                'name' => $profile->user->name,
                'distance' => $this->distanceKm(
                    $profile->resolvedLatitude(),
                    $profile->resolvedLongitude(),
                    is_numeric($this->lat) ? (float) $this->lat : null,
                    is_numeric($this->lng) ? (float) $this->lng : null,
                ),
                'active' => $activeCount,
                'selected' => in_array($profile->id, $this->selectedProfiles, true),
            ];
        }

        usort($rows, function (array $a, array $b) {
            $distanceA = $a['distance'] ?? PHP_INT_MAX;
            $distanceB = $b['distance'] ?? PHP_INT_MAX;

            return [$distanceA, $a['active']] <=> [$distanceB, $b['active']];
        });

        return $rows;
    }

    public function offersForDetail(): array
    {
        if (! $this->detailId) {
            return [];
        }

        return DB::table('task_assignments')
            ->join('volunteer_profiles', 'volunteer_profiles.id', '=', 'task_assignments.volunteer_profile_id')
            ->join('users', 'users.id', '=', 'volunteer_profiles.user_id')
            ->where('task_assignments.volunteer_task_id', $this->detailId)
            ->select('task_assignments.id', 'task_assignments.status', 'users.name', 'volunteer_profiles.domicile_lat', 'volunteer_profiles.domicile_lng')
            ->orderBy('users.name')
            ->get()
            ->all();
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

    private function distanceKm(?float $lat1, ?float $lng1, ?float $lat2, ?float $lng2): ?float
    {
        if ($lat1 === null || $lng1 === null || $lat2 === null || $lng2 === null) {
            return null;
        }

        $earth = 6371;
        $deltaLat = deg2rad($lat2 - $lat1);
        $deltaLng = deg2rad($lng2 - $lng1);

        $a = sin($deltaLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($deltaLng / 2) ** 2;

        return round(2 * $earth * asin(min(1, sqrt($a))), 1);
    }

    private function distanceBetweenMeters(?float $lat1, ?float $lng1, ?float $lat2, ?float $lng2): ?float
    {
        if ($lat1 === null || $lng1 === null || $lat2 === null || $lng2 === null) {
            return null;
        }

        $earth = 6371000;
        $deltaLat = deg2rad($lat2 - $lat1);
        $deltaLng = deg2rad($lng2 - $lng1);

        $a = sin($deltaLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($deltaLng / 2) ** 2;

        return round(2 * $earth * asin(min(1, sqrt($a))), 0);
    }

    private function formatDistance(?float $meters): string
    {
        if ($meters === null) {
            return '-';
        }

        if ($meters >= 1000) {
            return number_format($meters / 1000, 1, ',', '.').' km';
        }

        return number_format($meters, 0, ',', '.').' m';
    }

    public function notify(string $message, string $type = 'success'): void
    {
        $this->notification = $message;
        $this->notificationType = $type;
    }

    public function dismissNotification(): void
    {
        $this->notification = null;
    }

    public function render()
    {
        $detailTask = $this->detailId ? VolunteerTask::find($this->detailId) : null;
        $profileId = $this->currentUser()->volunteerProfile?->id;

        $myAssignments = $profileId
            ? DB::table('task_assignments')
                ->where('volunteer_profile_id', $profileId)
                ->get(['id', 'volunteer_task_id', 'status'])
                ->keyBy('volunteer_task_id')
            : collect();

        return view('livewire.volunteer.task-manager', [
            'tasks' => $this->tasks(),
            'myAssignments' => $myAssignments,
            'counts' => $this->statusCounts(),
            'myCounts' => $this->myStatusCounts(),
            'myAssignment' => $this->detailId ? $this->myAssignmentForTask($this->detailId) : null,
            'taskReports' => $this->detailId ? $this->taskReports($this->detailId) : collect(),
            'reportDistance' => $this->showReportModal ? $this->reportDistanceMeters() : null,
            'skills' => Skill::orderBy('id')->get(),
            'shelters' => DB::table('shelters')->orderBy('name')->get(['id', 'name']),
            'sosOptions' => DB::table('sos_requests')
                ->join('users', 'sos_requests.requester_id', '=', 'users.id')
                ->whereIn('sos_requests.status', ['baru', 'ditangani'])
                ->select('sos_requests.id', 'sos_requests.help_type', 'sos_requests.people_count', 'users.name as requester_name')
                ->orderByDesc('sos_requests.created_at')
                ->get(),
            'recommendations' => $this->recommendations(),
            'detailTask' => $detailTask,
            'offers' => $this->offersForDetail(),
            'skillName' => $this->skillId ? Skill::where('id', $this->skillId)->value('name') : null,
        ]);
    }
}
