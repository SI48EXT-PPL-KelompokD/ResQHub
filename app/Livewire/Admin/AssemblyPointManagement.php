<?php

namespace App\Livewire\Admin;

use App\Http\Requests\AssemblyPoint\StoreAssemblyPointRequest;
use App\Http\Requests\AssemblyPoint\UpdateAssemblyPointRequest;
use App\Models\ActivityLog;
use App\Models\AssemblyPoint;
use App\Models\DisasterEvent;
use App\Models\Shelter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Manajemen titik kumpul evakuasi oleh koordinator (PBI-06 / SCRUM-63).
 */
#[Layout('layouts.admin')]
#[Title('Titik Kumpul Evakuasi')]
class AssemblyPointManagement extends Component
{
    use WithPagination;

    public bool $showCreateModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public string $status = 'aktif';

    public $disaster_event_id = '';

    public ?string $shelter_id = null;

    public string $name = '';

    public string $place_type = 'lapangan';

    public $lat = -6.9935000;

    public $lng = 107.6250000;

    public $capacity = '';

    public string $access_note = '';

    public ?array $notification = null;

    protected string $paginationTheme = 'tailwind';

    public function mount(): void
    {
        $this->authorize('viewAny', AssemblyPoint::class);
    }

    public function openCreateModal(): void
    {
        $this->authorize('create', AssemblyPoint::class);

        $this->resetForm();
        $this->disaster_event_id = DisasterEvent::active()->value('id') ?? '';
        $this->showCreateModal = true;
    }

    public function openEditModal(int $id): void
    {
        $point = AssemblyPoint::findOrFail($id);
        $this->authorize('update', $point);

        $this->resetValidation();
        $this->editingId = $point->id;
        $this->disaster_event_id = $point->disaster_event_id;
        $this->shelter_id = $point->shelter_id !== null ? (string) $point->shelter_id : null;
        $this->name = $point->name;
        $this->place_type = $point->place_type;
        $this->lat = $point->lat;
        $this->lng = $point->lng;
        $this->capacity = $point->capacity;
        $this->access_note = (string) $point->access_note;
        $this->status = $point->status;
        $this->showCreateModal = true;
    }

    public function update(): void
    {
        $point = AssemblyPoint::findOrFail($this->editingId);
        $this->authorize('update', $point);

        $request = new UpdateAssemblyPointRequest;
        $request->merge($this->formData() + ['status' => $this->status]);

        $data = $this->validate($request->rules(), $request->messages());

        $point->fill([
            'disaster_event_id' => $data['disaster_event_id'],
            'shelter_id' => $data['shelter_id'] ?: null,
            'name' => trim($data['name']),
            'place_type' => $data['place_type'],
            'lat' => (float) $data['lat'],
            'lng' => (float) $data['lng'],
            'capacity' => (int) $data['capacity'],
            'status' => $data['status'],
            'access_note' => trim((string) $data['access_note']) ?: null,
        ]);

        $changed = array_keys($point->getDirty());
        $point->save();

        if ($changed !== []) {
            ActivityLog::record(auth()->id(), $point, 'titik_kumpul_diubah', [
                'name' => $point->name,
                'status' => $point->status,
                'changed' => $changed,
            ]);
        }

        $this->closeCreateModal();
        $this->notification = [
            'type' => 'success',
            'message' => "Titik kumpul '{$point->name}' berhasil diperbarui.",
        ];
    }

    public function confirmDelete(int $id): void
    {
        $this->authorize('delete', AssemblyPoint::findOrFail($id));
        $this->deletingId = $id;
    }

    public function cancelDelete(): void
    {
        $this->deletingId = null;
    }

    public function delete(): void
    {
        $point = AssemblyPoint::findOrFail($this->deletingId);
        $this->authorize('delete', $point);

        ActivityLog::record(auth()->id(), $point, 'titik_kumpul_dihapus', [
            'disaster_event_id' => $point->disaster_event_id,
            'name' => $point->name,
        ]);
        $point->delete();

        $this->deletingId = null;
        $this->resetPage();
        $this->notification = [
            'type' => 'success',
            'message' => "Titik kumpul '{$point->name}' berhasil dihapus.",
        ];
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
        $this->resetValidation();
        $this->resetForm();
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'status', 'disaster_event_id', 'shelter_id', 'name', 'capacity', 'access_note']);
        $this->place_type = 'lapangan';
        $this->lat = -6.9935000;
        $this->lng = 107.6250000;
    }

    public function updatedDisasterEventId(): void
    {
        // Posko tujuan harus sekejadian, jadi pilihan lama dibuang saat kejadian berganti
        $this->shelter_id = null;
    }

    public function dismissNotification(): void
    {
        $this->notification = null;
    }

    public function store(): void
    {
        $this->authorize('create', AssemblyPoint::class);

        $request = new StoreAssemblyPointRequest;
        $request->merge($this->formData());

        $data = $this->validate($request->rules(), $request->messages());

        $point = AssemblyPoint::create([
            'disaster_event_id' => $data['disaster_event_id'],
            'shelter_id' => $data['shelter_id'] ?: null,
            'coordinator_id' => auth()->id(),
            'name' => trim($data['name']),
            'place_type' => $data['place_type'],
            'lat' => (float) $data['lat'],
            'lng' => (float) $data['lng'],
            'capacity' => (int) $data['capacity'],
            'status' => 'aktif',
            'access_note' => trim((string) $data['access_note']) ?: null,
        ]);

        ActivityLog::record(auth()->id(), $point, 'titik_kumpul_ditambahkan', [
            'disaster_event_id' => $point->disaster_event_id,
            'name' => $point->name,
            'place_type' => $point->place_type,
            'capacity' => $point->capacity,
        ]);

        $this->closeCreateModal();
        $this->resetPage();
        $this->notification = [
            'type' => 'success',
            'message' => "Titik kumpul '{$point->name}' berhasil ditambahkan dan berstatus Aktif.",
        ];
    }

    private function formData(): array
    {
        return [
            'disaster_event_id' => $this->disaster_event_id,
            'shelter_id' => $this->shelter_id,
            'name' => $this->name,
            'place_type' => $this->place_type,
            'lat' => $this->lat,
            'lng' => $this->lng,
            'capacity' => $this->capacity,
            'access_note' => $this->access_note,
        ];
    }

    public function render()
    {
        $points = AssemblyPoint::query()
            ->with(['disasterEvent', 'shelter'])
            ->where('coordinator_id', auth()->id())
            ->latest('id')
            ->paginate(10);

        $shelterOptions = Shelter::query()
            ->where('coordinator_id', auth()->id())
            ->where('disaster_event_id', $this->disaster_event_id ?: 0)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('livewire.admin.assembly-point-management', [
            'deletingPoint' => $this->deletingId ? $points->firstWhere('id', $this->deletingId) : null,
            'points' => $points,
            'events' => DisasterEvent::active()->orderBy('name')->get(['id', 'name']),
            'shelterOptions' => $shelterOptions,
        ]);
    }
}
