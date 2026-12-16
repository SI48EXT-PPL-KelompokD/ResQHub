<?php

namespace App\Livewire\Volunteer;

use App\Models\Skill;
use App\Models\TaskAssignment;
use App\Models\VolunteerProfile;
use App\Models\VolunteerTask;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class RecommendationManager extends Component
{
    public function render()
    {
        return '';
    }

    public function mount(): void
    {
        //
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
}