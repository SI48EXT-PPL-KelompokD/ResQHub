<?php

namespace App\Livewire\Volunteer;

use App\Models\Skill;
use App\Models\SosRequest;
use App\Models\TaskAssignment;
use App\Models\User;
use App\Models\VolunteerTask;
use App\Notifications\TaskUpdated;
use App\Services\TaskCompletionService;
use App\Services\TaskOfferService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
#[Title('Tugas Relawan')]
class TaskManager extends Component
{
    use Concerns\ManagesTaskCancellation;
    use Concerns\ManagesTaskOffers;
    use Concerns\ManagesTaskReports;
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

    public ?string $notification = null;

    public string $notificationType = 'success';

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
            $this->notify('Tugas yang sudah dibatalkan atau selesai tidak dapat diubah.', 'error');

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

        $sos = SosRequest::query()->open()->forCoordinator($this->currentUser())
            ->with('requester:id,name')->find($this->sosRequestId);

        if (! $sos) {
            $this->sosRequestId = null;

            $this->notify('SOS ini tidak tersedia untuk penugasan.', 'error');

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

        $this->title = ucfirst($sos->help_type).' '.$sos->requester->name.' ('.$sos->people_count.' orang)';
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

    public function saveChanges(): void
    {
        if (! $this->isCoordinator() || ! $this->editingId) {
            return;
        }

        $task = VolunteerTask::findOrFail($this->editingId);

        if (! in_array($task->status, ['terbuka', 'berjalan'], true)) {
            $this->notify('Tugas yang sudah dibatalkan atau selesai tidak dapat diubah.', 'error');

            return;
        }

        $validated = $this->validateTaskForm();
        $existingAssignmentIds = $task->assignments()
            ->whereIn('status', ['ditawarkan', 'diterima'])
            ->pluck('id');

        try {
            $offered = app(TaskOfferService::class)->updateWithOffers($task, [
                'shelter_id' => $validated['shelterId'] ?? null,
                'skill_id' => $validated['skillId'],
                'title' => $validated['title'],
                'description' => $validated['description'],
                'lat' => $validated['lat'],
                'lng' => $validated['lng'],
                'quota' => (int) $validated['quota'],
                'start_at' => $validated['startAt'],
                'end_at' => $validated['endAt'],
            ], $this->selectedProfiles, (int) $this->skillId);
        } catch (ValidationException $exception) {
            $errors = $exception->errors();

            if (isset($errors['task'])) {
                $this->notify($errors['task'][0], 'error');

                return;
            }

            foreach ($errors as $field => $messages) {
                $this->addError($field, $messages[0]);
            }

            return;
        }

        $task->refresh();

        $task->assignments()
            ->whereIn('id', $existingAssignmentIds)
            ->with('volunteerProfile.user')
            ->get()
            ->each(fn (TaskAssignment $assignment) => $assignment->volunteerProfile?->user?->notify(new TaskUpdated($task)));

        $this->notify($offered > 0
            ? "Perubahan tugas \"{$task->title}\" disimpan, {$offered} penawaran baru dikirim, dan relawan yang ditugaskan diberi notifikasi."
            : "Perubahan tugas \"{$task->title}\" disimpan dan relawan yang ditugaskan diberi notifikasi.");

        $this->closePanel();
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

        if (! app(TaskCompletionService::class)->finish($task, null, $this->currentUser())) {
            $this->notify('Status tugas sudah berubah. Muat ulang daftar tugas.', 'error');

            return;
        }

        $this->notify("Tugas \"{$task->title}\" ditandai selesai dan {$accepted} relawan menerima notifikasi.");
        $this->detailId = $task->id;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateTaskForm(bool $withSos = false): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'skillId' => ['required', 'integer', 'exists:skills,id'],
            'quota' => ['required', 'integer', 'min:1', 'max:50'],
            'startAt' => ['required', 'date'],
            'endAt' => ['required', 'date', 'after:startAt'],
            'shelterId' => ['nullable', 'integer', 'exists:shelters,id'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ];

        if ($withSos) {
            $rules['sosRequestId'] = ['nullable', 'integer'];
        }

        return $this->validate($rules, [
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

    public function tasks(): Collection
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

    public function notify(string $message, string $type = 'success'): void
    {
        $this->notification = $message;
        $this->notificationType = $type;
    }

    public function dismissNotification(): void
    {
        $this->notification = null;
    }

    public function render(): View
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
            'sosOptions' => $this->isCoordinator()
                ? SosRequest::query()->open()->forCoordinator($this->currentUser())->with('requester:id,name')
                    ->orderByUrgency()->get(['id', 'requester_id', 'people_count'])
                : collect(),
            'recommendations' => $this->recommendations(),
            'detailTask' => $detailTask,
            'offers' => $this->offersForDetail(),
            'skillName' => $this->skillId ? Skill::where('id', $this->skillId)->value('name') : null,
        ]);
    }
}
