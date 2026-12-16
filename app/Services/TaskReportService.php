<?php

namespace App\Services;

use App\Models\TaskAssignment;
use App\Models\TaskReport;
use App\Models\User;
use App\Models\VolunteerTask;
use App\Notifications\TaskReportSubmitted;
use App\Notifications\TaskUpdated;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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
        $task = $assignment->volunteerTask;

        $lat = is_numeric($data['lat'] ?? null) ? (float) $data['lat'] : (float) $task->lat;
        $lng = is_numeric($data['lng'] ?? null) ? (float) $data['lng'] : (float) $task->lng;

        $paths = $this->storePhotos($photos);
        $note = trim((string) ($data['note'] ?? ''));

        $report = TaskReport::create([
            'task_assignment_id' => $assignment->id,
            'type' => $data['type'],
            'lat' => $lat,
            'lng' => $lng,
            'note' => $note !== '' ? $note : null,
            'photo_path' => $paths[0] ?? null,
            'photo_paths' => $paths !== [] ? $paths : null,
        ]);

        if ($data['type'] === 'selesai') {
            $assignment->update(['status' => 'selesai']);
        }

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
        $task = $report->assignment?->volunteerTask;

        $lat = is_numeric($data['lat'] ?? null) ? (float) $data['lat'] : (float) ($task?->lat ?? $report->lat);
        $lng = is_numeric($data['lng'] ?? null) ? (float) $data['lng'] : (float) ($task?->lng ?? $report->lng);

        $previousPaths = $report->photoPaths();
        $keptPaths = array_values(array_intersect($previousPaths, $keepPaths));
        $paths = array_values(array_merge($keptPaths, $this->storePhotos($photos)));
        $note = trim((string) ($data['note'] ?? ''));

        $report->update([
            'type' => $data['type'],
            'lat' => $lat,
            'lng' => $lng,
            'note' => $note !== '' ? $note : null,
            'photo_path' => $paths[0] ?? null,
            'photo_paths' => $paths !== [] ? $paths : null,
        ]);

        foreach (array_diff($previousPaths, $paths) as $removedPath) {
            Storage::disk('public')->delete($removedPath);
        }

        if ($data['type'] === 'selesai') {
            $report->assignment?->update(['status' => 'selesai']);
        } elseif ($report->assignment?->status === 'selesai') {
            $report->assignment?->update(['status' => 'diterima']);
        }
    }

    public function delete(TaskReport $report): void
    {
        foreach ($report->photoPaths() as $photoPath) {
            Storage::disk('public')->delete($photoPath);
        }

        if ($report->type === 'selesai') {
            $report->assignment?->update(['status' => 'diterima']);
        }

        $report->delete();
    }

    /**
     * Konfirmasi laporan koordinator. Bila seluruh relawan sudah menyelesaikan
     * tugas dan laporannya dikonfirmasi, tugas otomatis ditutup.
     *
     * @return VolunteerTask|null tugas yang otomatis diselesaikan
     */
    public function confirm(TaskReport $report): ?VolunteerTask
    {
        $report->update(['confirmed_at' => now()]);

        $task = $report->assignment?->volunteerTask;

        if ($task && $this->finalizeTaskFromReports($task)) {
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

    private function notifyCoordinators(TaskReport $report): void
    {
        $task = $report->assignment?->volunteerTask;

        $recipients = $task && $task->created_by
            ? User::whereKey($task->created_by)->get()
            : User::whereIn('role', ['koordinator', 'admin'])->get();

        $recipients->each(fn (User $user) => $user->notify(new TaskReportSubmitted($report)));
    }
}
