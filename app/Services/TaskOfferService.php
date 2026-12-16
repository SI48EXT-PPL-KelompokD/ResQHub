<?php

namespace App\Services;

use App\Models\SosRequest;
use App\Models\TaskAssignment;
use App\Models\User;
use App\Models\VolunteerProfile;
use App\Models\VolunteerTask;
use App\Notifications\TaskOfferReceived;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskOfferService
{
    /**
     * Buat tugas baru sekaligus kirim penawaran ke relawan terpilih.
     * Mengembalikan null bila belum ada kejadian bencana aktif.
     *
     * @param  array<string, mixed>  $data
     * @param  list<int|string>  $profileIds
     */
    public function createWithOffers(array $data, User $coordinator, array $profileIds): ?VolunteerTask
    {
        return DB::transaction(function () use ($data, $coordinator, $profileIds) {
            $sos = null;

            if ($data['sosRequestId'] !== null) {
                $sos = SosRequest::query()
                    ->open()
                    ->forCoordinator($coordinator)
                    ->lockForUpdate()
                    ->find($data['sosRequestId']);

                if (! $sos) {
                    throw ValidationException::withMessages(['sosRequestId' => 'SOS ini tidak tersedia untuk penugasan.']);
                }
            }

            $eventId = $sos?->disaster_event_id
                ?? DB::table('disaster_events')->where('status', 'aktif')->value('id')
                ?? DB::table('disaster_events')->value('id');

            if (! $eventId) {
                return null;
            }

            $task = VolunteerTask::create([
                'disaster_event_id' => $eventId,
                'shelter_id' => $data['shelterId'] ?? null,
                'sos_request_id' => $data['sosRequestId'] ?? null,
                'skill_id' => $data['skillId'],
                'title' => $data['title'],
                'description' => $data['description'],
                'lat' => $data['lat'],
                'lng' => $data['lng'],
                'quota' => (int) $data['quota'],
                'start_at' => $data['startAt'],
                'end_at' => $data['endAt'],
                'status' => 'terbuka',
                'created_by' => $coordinator->id,
            ]);

            $this->createOffers($task, $profileIds, (int) $data['skillId']);

            if ($sos?->isNew()) {
                $sos->transitionTo(SosRequest::STATUS_HANDLED, $coordinator);
            }

            return $task;
        });
    }

    /**
     * Kirim penawaran tambahan saat tugas diubah, tanpa menurunkan status
     * penugasan yang sudah aktif.
     *
     * @param  list<int|string>  $profileIds
     */
    public function offerSelected(VolunteerTask $task, array $profileIds, int $skillId): int
    {
        if ($profileIds === [] || ! in_array($task->status, ['terbuka', 'berjalan'], true)) {
            return 0;
        }

        $taken = $task->assignments()
            ->whereIn('status', ['ditawarkan', 'diterima', 'selesai'])
            ->count();

        $remaining = max(0, $task->quota - $taken);

        if ($remaining === 0) {
            return 0;
        }

        $assignedProfileIds = $task->assignments()
            ->pluck('volunteer_profile_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $profiles = VolunteerProfile::with('user')
            ->whereIn('id', array_slice($profileIds, 0, $remaining))
            ->whereNotIn('id', $assignedProfileIds)
            ->whereHas('skills', fn ($query) => $query->where('skills.id', $skillId))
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

    /** @return list<object> */
    public function offersFor(int $taskId): array
    {
        return DB::table('task_assignments')
            ->join('volunteer_profiles', 'volunteer_profiles.id', '=', 'task_assignments.volunteer_profile_id')
            ->join('users', 'users.id', '=', 'volunteer_profiles.user_id')
            ->where('task_assignments.volunteer_task_id', $taskId)
            ->select('task_assignments.id', 'task_assignments.status', 'users.name', 'volunteer_profiles.domicile_lat', 'volunteer_profiles.domicile_lng')
            ->orderBy('users.name')
            ->get()
            ->all();
    }

    /**
     * @param  list<int|string>  $profileIds
     */
    private function createOffers(VolunteerTask $task, array $profileIds, int $skillId): void
    {
        $profiles = VolunteerProfile::with('user')
            ->whereIn('id', array_slice($profileIds, 0, $task->quota))
            ->whereHas('skills', fn ($query) => $query->where('skills.id', $skillId))
            ->get();

        foreach ($profiles as $profile) {
            TaskAssignment::create([
                'volunteer_task_id' => $task->id,
                'volunteer_profile_id' => $profile->id,
                'status' => 'ditawarkan',
            ]);

            $profile->user?->notify(new TaskOfferReceived($task));
        }
    }
}
