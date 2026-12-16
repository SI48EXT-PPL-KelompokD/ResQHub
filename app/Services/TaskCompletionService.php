<?php

namespace App\Services;

use App\Models\SosRequest;
use App\Models\TaskAssignment;
use App\Models\TaskReport;
use App\Models\User;
use App\Models\VolunteerTask;
use App\Notifications\TaskUpdated;
use Illuminate\Support\Facades\DB;

class TaskCompletionService
{
    /**
     * Tandai tugas selesai dan tutup SOS asal bila tidak ada tugas aktif lain.
     * Bila $report diisi, laporan tersebut dikonfirmasi lebih dulu dan tugas
     * hanya selesai setelah seluruh laporan selesai relawan terkonfirmasi.
     */
    public function finish(VolunteerTask $task, ?TaskReport $report, User $operator): bool
    {
        return DB::transaction(function () use ($task, $report, $operator): bool {
            $sos = $task->sos_request_id
                ? SosRequest::query()->forCoordinator($operator)->lockForUpdate()->findOrFail($task->sos_request_id)
                : null;

            $task = VolunteerTask::query()->lockForUpdate()->findOrFail($task->id);

            if ($report) {
                $report = TaskReport::query()->lockForUpdate()->findOrFail($report->id);

                if ($report->isConfirmed()) {
                    return false;
                }

                $report->update(['confirmed_at' => now()]);
            }

            if (! in_array($task->status, ['terbuka', 'berjalan'], true)) {
                return false;
            }

            $canFinish = $report
                ? $this->allDoneReportsConfirmed($task)
                : $task->assignments()->where('status', 'diterima')->exists();

            if (! $canFinish) {
                return false;
            }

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

            if ($sos?->isOpen() && ! $sos->volunteerTasks()->whereIn('status', ['terbuka', 'berjalan'])->exists()) {
                $sos->transitionTo(SosRequest::STATUS_COMPLETED, $operator);
            }

            $task->assignments()
                ->where('status', 'selesai')
                ->with('volunteerProfile.user')
                ->get()
                ->each(fn (TaskAssignment $assignment) => $assignment->volunteerProfile?->user?->notify(new TaskUpdated($task)));

            return true;
        });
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
}
