<?php

namespace App\Services;

use App\Models\TaskAssignment;
use App\Models\TaskReport;
use App\Models\User;
use App\Models\VolunteerTask;
use App\Notifications\TaskReportSubmitted;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TaskReportService
{
    /**
     * Simpan laporan pelaksanaan tugas beserta fotonya.
     *
     * @param  array{type: string, note?: ?string, lat?: mixed, lng?: mixed}  $data
     * @param  array<int, mixed>  $photos  daftar file foto baru
     */
    public function create(TaskAssignment $assignment, array $data, array $photos = []): TaskReport
    {
        $report = DB::transaction(function () use ($assignment, $data, $photos): TaskReport {
            $lockedAssignment = $this->lockActiveAssignment($assignment, ['diterima']);
            $task = $lockedAssignment->volunteerTask;
            $lat = is_numeric($data['lat'] ?? null) ? (float) $data['lat'] : (float) $task->lat;
            $lng = is_numeric($data['lng'] ?? null) ? (float) $data['lng'] : (float) $task->lng;
            $paths = $this->storePhotos($photos);
            $note = trim((string) ($data['note'] ?? ''));

            $report = TaskReport::create([
                'task_assignment_id' => $lockedAssignment->id,
                'type' => $data['type'],
                'lat' => $lat,
                'lng' => $lng,
                'note' => $note !== '' ? $note : null,
                'photo_path' => $paths[0] ?? null,
                'photo_paths' => $paths !== [] ? $paths : null,
            ]);

            if ($data['type'] === 'selesai') {
                $lockedAssignment->update(['status' => 'selesai']);
            }

            return $report->load('assignment.volunteerTask');
        });

        $this->notifyCoordinators($report);

        return $report;
    }

    /**
     * Perbarui laporan yang belum dikonfirmasi. Foto lama yang tidak lagi
     * dipilih akan dihapus dari storage.
     *
     * @param  array{type: string, note?: ?string, lat?: mixed, lng?: mixed}  $data
     * @param  array<int, mixed>  $photos
     * @param  list<string>  $keepPaths
     */
    public function update(TaskReport $report, array $data, array $photos = [], array $keepPaths = []): void
    {
        $removedPaths = DB::transaction(function () use ($report, $data, $photos, $keepPaths): array {
            $assignment = $report->assignment;
            if (! $assignment) {
                throw $this->inactiveReportException();
            }

            $lockedAssignment = $this->lockAssignmentForReportMutation($assignment);
            $lockedReport = TaskReport::query()
                ->lockForUpdate()
                ->where('task_assignment_id', $lockedAssignment->id)
                ->find($report->id);

            if (! $lockedReport || $lockedReport->isConfirmed()) {
                throw $this->inactiveReportException();
            }

            $task = $lockedAssignment->volunteerTask;
            $lat = is_numeric($data['lat'] ?? null) ? (float) $data['lat'] : (float) ($task->lat ?? $lockedReport->lat);
            $lng = is_numeric($data['lng'] ?? null) ? (float) $data['lng'] : (float) ($task->lng ?? $lockedReport->lng);
            $previousPaths = $lockedReport->photoPaths();
            $keptPaths = array_values(array_intersect($previousPaths, $keepPaths));
            $paths = array_values(array_merge($keptPaths, $this->storePhotos($photos)));
            $note = trim((string) ($data['note'] ?? ''));

            $lockedReport->update([
                'type' => $data['type'],
                'lat' => $lat,
                'lng' => $lng,
                'note' => $note !== '' ? $note : null,
                'photo_path' => $paths[0] ?? null,
                'photo_paths' => $paths !== [] ? $paths : null,
            ]);

            if (in_array($lockedAssignment->volunteerTask->status, ['terbuka', 'berjalan'], true)) {
                if ($data['type'] === 'selesai') {
                    $lockedAssignment->update(['status' => 'selesai']);
                } elseif ($lockedAssignment->status === 'selesai') {
                    $lockedAssignment->update(['status' => 'diterima']);
                }
            }

            return array_values(array_diff($previousPaths, $paths));
        });

        foreach ($removedPaths as $removedPath) {
            Storage::disk('public')->delete($removedPath);
        }
    }

    public function delete(TaskReport $report): void
    {
        $photoPaths = DB::transaction(function () use ($report): array {
            $assignment = $report->assignment;
            if (! $assignment) {
                throw $this->inactiveReportException();
            }

            $lockedAssignment = $this->lockAssignmentForReportMutation($assignment);
            $lockedReport = TaskReport::query()
                ->lockForUpdate()
                ->where('task_assignment_id', $lockedAssignment->id)
                ->find($report->id);

            if (! $lockedReport || $lockedReport->isConfirmed()) {
                throw $this->inactiveReportException();
            }

            $photoPaths = $lockedReport->photoPaths();

            if ($lockedReport->type === 'selesai'
                && in_array($lockedAssignment->volunteerTask->status, ['terbuka', 'berjalan'], true)) {
                $lockedAssignment->update(['status' => 'diterima']);
            }

            $lockedReport->delete();

            return $photoPaths;
        });

        foreach ($photoPaths as $photoPath) {
            Storage::disk('public')->delete($photoPath);
        }
    }

    /**
     * Konfirmasi laporan koordinator. Bila seluruh relawan sudah menyelesaikan
     * tugas dan laporannya dikonfirmasi, tugas otomatis ditutup.
     *
     * @return VolunteerTask|null tugas yang otomatis diselesaikan
     */
    public function confirm(TaskReport $report, User $operator): ?VolunteerTask
    {
        $task = $report->assignment?->volunteerTask;

        if ($task && app(TaskCompletionService::class)->finish($task, $report, $operator)) {
            return $task;
        }

        return null;
    }

    /**
     * Linimasa laporan pada satu tugas. Bila $profileId diisi, hanya laporan
     * milik relawan tersebut yang dikembalikan.
     *
     * @return Collection<int, TaskReport>
     */
    public function timeline(int $taskId, ?int $profileId = null): Collection
    {
        $query = TaskReport::with(['assignment.volunteerProfile.user'])
            ->whereHas('assignment', fn ($query) => $query->where('volunteer_task_id', $taskId))
            ->orderBy('created_at')
            ->orderBy('id');

        if ($profileId !== null) {
            $query->whereHas('assignment', fn ($query) => $query->where('volunteer_profile_id', $profileId));
        }

        return $query->get();
    }

    /**
     * @param  array<int, mixed>  $photos
     * @return list<string>
     */
    private function storePhotos(array $photos): array
    {
        $paths = [];

        foreach ($photos as $photo) {
            $paths[] = $photo->store('tasks', 'public');
        }

        return $paths;
    }

    /**
     * Lock task before assignment to serialize report writes with cancellation.
     *
     * @param  list<string>  $allowedStatuses
     */
    private function lockActiveAssignment(TaskAssignment $assignment, array $allowedStatuses): TaskAssignment
    {
        $task = VolunteerTask::query()
            ->lockForUpdate()
            ->find($assignment->volunteer_task_id);

        if (! $task || ! in_array($task->status, ['terbuka', 'berjalan'], true)) {
            throw $this->inactiveReportException();
        }

        $lockedAssignment = TaskAssignment::query()
            ->lockForUpdate()
            ->whereKey($assignment->id)
            ->where('volunteer_task_id', $task->id)
            ->first();

        if (! $lockedAssignment || ! in_array($lockedAssignment->status, $allowedStatuses, true)) {
            throw $this->inactiveReportException();
        }

        return $lockedAssignment->setRelation('volunteerTask', $task);
    }

    private function lockAssignmentForReportMutation(TaskAssignment $assignment): TaskAssignment
    {
        $task = VolunteerTask::query()
            ->lockForUpdate()
            ->find($assignment->volunteer_task_id);

        if (! $task) {
            throw $this->inactiveReportException();
        }

        $lockedAssignment = TaskAssignment::query()
            ->lockForUpdate()
            ->whereKey($assignment->id)
            ->where('volunteer_task_id', $task->id)
            ->first();

        if (! $lockedAssignment
            || (in_array($task->status, ['terbuka', 'berjalan'], true)
                && ! in_array($lockedAssignment->status, ['diterima', 'selesai'], true))) {
            throw $this->inactiveReportException();
        }

        return $lockedAssignment->setRelation('volunteerTask', $task);
    }

    private function inactiveReportException(): ValidationException
    {
        return ValidationException::withMessages([
            'report' => 'Penugasan tidak ditemukan atau laporan sudah dikonfirmasi.',
        ]);
    }

    private function notifyCoordinators(TaskReport $report): void
    {
        $task = $report->assignment?->volunteerTask;

        $recipients = $task && $task->created_by
            ? User::whereKey($task->created_by)->get()
            : User::whereIn('role', ['koordinator', 'admin'])->get();

        $recipients->each(fn (User $user) => $user->notify(new TaskReportSubmitted($report)));
    }
}
