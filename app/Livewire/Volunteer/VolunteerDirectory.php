<?php

namespace App\Livewire\Volunteer;

use App\Models\Skill;
use App\Models\User;
use App\Models\VolunteerProfile;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Daftar relawan untuk koordinator (PBI-19).
 * Menampilkan profil relawan/nakes beserta keahlian dan wilayah domisili,
 * dengan filter keahlian, wilayah, dan kesiapan.
 */
#[Layout('layouts.admin')]
#[Title('Daftar Relawan - ResQHub')]
class VolunteerDirectory extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'tailwind';

    public ?int $skillFilter = null;

    public string $regencyFilter = '';

    public string $availabilityFilter = '';

    public string $search = '';

    public function mount(): void
    {
        $user = auth()->user();

        if (! $user || ! in_array($user->role, ['admin', 'koordinator'], true)) {
            abort(403, 'Akses Ditolak: Daftar relawan hanya untuk koordinator.');
        }
    }

    public function updated($property, $value = null): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['skillFilter', 'regencyFilter', 'availabilityFilter', 'search']);
        $this->resetPage();
    }

    public function render()
    {
        $profiles = VolunteerProfile::query()
            ->select('volunteer_profiles.*')
            ->join('users', 'users.id', '=', 'volunteer_profiles.user_id')
            ->with(['user', 'skills'])
            ->withCount(['assignments as active_tasks_count' => function ($query) {
                $query->whereIn('status', ['ditawarkan', 'diterima'])
                    ->whereHas('volunteerTask', fn ($task) => $task->whereIn('status', ['terbuka', 'berjalan']));
            }])
            ->where('users.is_active', true)
            ->when($this->skillFilter, fn ($query) => $query->whereHas(
                'skills',
                fn ($skill) => $skill->where('skills.id', $this->skillFilter)
            ))
            ->when($this->regencyFilter !== '', fn ($query) => $query->where('users.regency', $this->regencyFilter))
            ->when($this->availabilityFilter !== '', fn ($query) => $query->where('volunteer_profiles.availability', $this->availabilityFilter))
            ->when(trim($this->search) !== '', fn ($query) => $query->where('users.name', 'like', '%'.trim($this->search).'%'))
            ->orderBy('users.name')
            ->paginate(9);

        return view('livewire.volunteer.volunteer-directory', [
            'profiles' => $profiles,
            'skills' => Skill::orderBy('name')->get(),
            'regencyOptions' => $this->regencyOptions(),
            'summary' => $this->summary(),
        ]);
    }

    private function regencyOptions()
    {
        return User::query()
            ->whereIn('id', VolunteerProfile::query()->select('user_id'))
            ->whereNotNull('regency')
            ->distinct()
            ->orderBy('regency')
            ->pluck('regency');
    }

    /** @return array{total: int, ready: int, assigned: int} */
    private function summary(): array
    {
        $base = VolunteerProfile::query()
            ->whereHas('user', fn ($query) => $query->where('is_active', true));

        return [
            'total' => (clone $base)->count(),
            'ready' => (clone $base)->where('availability', 'siap')->count(),
            'assigned' => (clone $base)->whereHas('assignments', fn ($query) => $query
                ->whereIn('status', ['ditawarkan', 'diterima'])
                ->whereHas('volunteerTask', fn ($task) => $task->whereIn('status', ['terbuka', 'berjalan']))
            )->count(),
        ];
    }
}
