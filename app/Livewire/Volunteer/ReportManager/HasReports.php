<?php

namespace App\Livewire\Volunteer\ReportManager;

use App\Models\TaskReport;
use App\Models\TaskAssignment;
use App\Models\User;
use App\Models\VolunteerProfile;
use App\Models\VolunteerTask;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

trait HasReports
{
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

    public string $reportLat = '';

    public string $reportLng = '';

    public array $reportPhotos = [];

    /** @var list<string> */
    public array $reportExistingPhotos = [];

    public bool $showDeleteReportModal = false;

    public ?int $deletingReportId = null;

    public string $deletingReportLabel = '';

    public function mount(): void
    {
        //
    }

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

    public function typeLabel(string $type): string
    {
        return match ($type) {
            'checkin' => 'Check-in',
            'progres' => 'Progres',
            'selesai' => 'Selesai',
            default => ucfirst((string) $type),
        };
    }

    public function photoPaths(TaskReport $report): array
    {
        $paths = array_values(array_filter($report->photo_paths ?? []));

        if ($paths !== []) {
            return $paths;
        }

        return $report->photo_path ? [$report->photo_path] : [];
    }

    public function photoCount(TaskReport $report): int
    {
        return count($this->photoPaths($report));
    }

    public function distanceBetweenMeters(?float $lat1, ?float $lng1, ?float $lat2, ?float $lng2): ?float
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

    public function formatDistance(?float $meters): string
    {
        if ($meters === null) {
            return '-';
        }

        if ($meters >= 1000) {
            return number_format($meters / 1000, 1, ',', '.').' km';
        }

        return number_format($meters, 0, ',', '.').' m';
    }

    public function currentUser(): mixed
    {
        return auth()->user();
    }

    public function isCoordinator(): bool
    {
        $user = $this->currentUser();

        return $user->isKoordinator() || $user->isAdmin();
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
                ->each(fn (TaskAssignment $assignment) => $assignment->volunteerProfile?->user?->notify(new \App\Notifications\TaskUpdated($task)));
        });

        return true;
    }

    private function validateReport(): void
    {
        $remainingSlots = max(0, 3 - count($this->reportExistingPhotos));

        $rules = [
            'reportType' => ['required', \Illuminate\Validation\Rule::in(array_keys(self::REPORT_TYPES))],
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

        $recipients->each(fn (User $user) => $user->notify(new \App\Notifications\TaskReportSubmitted($report)));
    }
}