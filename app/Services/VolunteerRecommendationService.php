<?php

namespace App\Services;

use App\Models\VolunteerProfile;
use App\Support\GeoDistance;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class VolunteerRecommendationService
{
    /**
     * Relawan berstatus siap dengan keahlian yang dibutuhkan, bebas jadwal
     * bentrok, diurutkan berdasarkan jarak domisili lalu jumlah tugas aktif.
     *
     * @param  list<int|string>  $selectedProfileIds
     * @return list<array{profile_id: int, name: string, distance: ?float, active: int, selected: bool}>
     */
    public function candidates(
        int $skillId,
        ?Carbon $start,
        ?Carbon $end,
        ?float $lat,
        ?float $lng,
        array $selectedProfileIds = [],
        ?int $excludeTaskId = null,
    ): array {
        $assignedProfileIds = $this->assignedProfileIds($excludeTaskId);

        $profiles = VolunteerProfile::with(['user', 'skills'])
            ->where('availability', 'siap')
            ->whereHas('skills', fn ($query) => $query->where('skills.id', $skillId))
            ->get()
            ->filter(fn (VolunteerProfile $profile) => $profile->user
                && $profile->user->is_active
                && ! in_array($profile->id, $assignedProfileIds, true));

        $rows = [];

        foreach ($profiles as $profile) {
            if ($start && $end && $this->hasScheduleConflict($profile->id, $start, $end, $excludeTaskId)) {
                continue;
            }

            $rows[] = [
                'profile_id' => $profile->id,
                'name' => $profile->user->name,
                'distance' => GeoDistance::kilometers(
                    $profile->resolvedLatitude(),
                    $profile->resolvedLongitude(),
                    $lat,
                    $lng,
                ),
                'active' => $this->activeTaskCount($profile->id),
                'selected' => in_array($profile->id, $selectedProfileIds, true),
            ];
        }

        usort($rows, function (array $a, array $b) {
            $distanceA = $a['distance'] ?? PHP_INT_MAX;
            $distanceB = $b['distance'] ?? PHP_INT_MAX;

            return [$distanceA, $a['active']] <=> [$distanceB, $b['active']];
        });

        return $rows;
    }

    /** @return list<int> */
    private function assignedProfileIds(?int $taskId): array
    {
        if (! $taskId) {
            return [];
        }

        return DB::table('task_assignments')
            ->where('volunteer_task_id', $taskId)
            ->pluck('volunteer_profile_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function activeTaskCount(int $profileId): int
    {
        return DB::table('task_assignments')
            ->join('volunteer_tasks', 'volunteer_tasks.id', '=', 'task_assignments.volunteer_task_id')
            ->where('task_assignments.volunteer_profile_id', $profileId)
            ->whereIn('task_assignments.status', ['ditawarkan', 'diterima'])
            ->whereIn('volunteer_tasks.status', ['terbuka', 'berjalan'])
            ->count();
    }

    private function hasScheduleConflict(int $profileId, Carbon $start, Carbon $end, ?int $excludeTaskId): bool
    {
        return DB::table('task_assignments')
            ->join('volunteer_tasks', 'volunteer_tasks.id', '=', 'task_assignments.volunteer_task_id')
            ->where('task_assignments.volunteer_profile_id', $profileId)
            ->whereIn('task_assignments.status', ['ditawarkan', 'diterima'])
            ->whereIn('volunteer_tasks.status', ['terbuka', 'berjalan'])
            ->when($excludeTaskId, fn ($query) => $query->where('volunteer_tasks.id', '!=', $excludeTaskId))
            ->where('volunteer_tasks.start_at', '<', $end)
            ->where('volunteer_tasks.end_at', '>', $start)
            ->exists();
    }
}
