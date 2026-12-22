<?php

namespace App\Services;

use App\Models\TaskAssignment;
use App\Models\VolunteerTask;
use App\Notifications\TaskUpdated;
use Illuminate\Support\Facades\DB;

class TaskCancellationService
{
    /**
     * Batalkan tugas yang masih terbuka beserta seluruh penawarannya.
     */
    public function cancel(VolunteerTask $task, string $reason): void
    {
        DB::transaction(function () use ($task, $reason) {
            $fresh = VolunteerTask::query()->lockForUpdate()->whereKey($task->id)->first();

            if (! $fresh || $fresh->status !== 'terbuka') {
                return;
            }

            $fresh->update([
                'status' => 'dibatalkan',
                'cancel_reason' => $reason,
            ]);

            $assignments = $fresh->assignments()
                ->lockForUpdate()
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
    }
}
