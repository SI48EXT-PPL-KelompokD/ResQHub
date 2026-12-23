<?php

namespace App\Livewire\Admin;

use App\Models\DisasterEvent;
use App\Models\Refugee;
use App\Models\Shelter;
use App\Services\ShelterService;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Manajemen Posko Evakuasi')]
class ShelterManagement extends Component
{
    use WithPagination;

    // Filter & Search
    public string $search = '';

    public string $statusFilter = '';

    public string $eventFilter = '';

    public string $capacityFilter = '';

    // Modal state (Tambah Posko)
    public bool $showCreateModal = false;

    // Modal state (Ubah Data Posko - SCRUM-55, SCRUM-56)
    public bool $showEditModal = false;

    public ?int $editingShelterId = null;

    public $edit_disaster_event_id = '';

    public string $edit_name = '';

    public string $edit_address = '';

    public $edit_lat = -6.9935000;

    public $edit_lng = 107.6250000;

    public $edit_capacity = '';

    public string $edit_contact = '';

    public int $edit_occupancy = 0;

    public string $edit_status = 'aktif';

    public string $edit_close_reason = '';

    // Modal state (Hapus Posko - SCRUM-55)
    public bool $showDeleteModal = false;

    public ?int $deletingShelterId = null;

    public string $deletingShelterName = '';

    public bool $deletingShelterCanBeDeleted = true;

    public array $deletingShelterBlockReasons = [];

    // Modal state (Detail Posko & Tab Fasilitas - PBI-05 / SCRUM-25)
    public bool $showDetailModal = false;

    public ?int $detailShelterId = null;

    public string $detailActiveTab = 'facilities'; // 'info' | 'facilities'

    // Modal state (Update Okupansi Pengungsi)
    public bool $showOccupancyModal = false;

    public ?int $selectedShelterId = null;

    public string $selectedShelterName = '';

    public int $selectedShelterCapacity = 0;

    public $newOccupancy = 0;

    // Form inputs (Tambah Posko)
    public $disaster_event_id = '';

    public string $name = '';

    public string $address = '';

    public $lat = -6.9935000;

    public $lng = 107.6250000;

    public $capacity = '';

    public string $contact = '';

    // Toast Notification
    public ?array $notification = null;

    protected string $paginationTheme = 'tailwind';

    public function mount(): void
    {
        $user = auth()->user();

        // Hanya Koordinator Posko dan Admin yang memiliki izin mengelola posko
        if (! $user || (! $user->isKoordinator() && ! $user->isAdmin())) {
            abort(403, 'Akses Ditolak: Hanya Koordinator Posko dan Admin yang berwenang mengelola data posko.');
        }

        $firstActive = DisasterEvent::active()->first();
        if ($firstActive) {
            $this->disaster_event_id = $firstActive->id;
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingEventFilter(): void
    {
        $this->resetPage();
    }

    public function updatingCapacityFilter(): void
    {
        $this->resetPage();
    }

    /**
     * Set atau toggle filter status kapasitas dari klik kartu widget.
     */
    public function setCapacityFilter(string $status): void
    {
        $this->capacityFilter = ($this->capacityFilter === $status) ? '' : $status;
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->resetForm();

        // Defaultkan ke kejadian bencana aktif pertama jika ada
        $firstActive = DisasterEvent::active()->first();
        if ($firstActive) {
            $this->disaster_event_id = $firstActive->id;
        }

        $this->showCreateModal = true;
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
        $this->resetValidation();
        $this->resetForm();
    }

    public function resetForm(): void
    {
        $this->disaster_event_id = '';
        $this->name = '';
        $this->address = '';
        $this->lat = -6.9935000;
        $this->lng = 107.6250000;
        $this->capacity = '';
        $this->contact = '';
    }

    public function dismissNotification(): void
    {
        $this->notification = null;
    }

    /**
     * Buka modal ubah posko evakuasi kelolaan koordinator.
     */
    public function openEditModal(int $shelterId): void
    {
        $shelter = $this->findAuthorizedShelter($shelterId);

        $this->editingShelterId = $shelter->id;
        $this->edit_disaster_event_id = $shelter->disaster_event_id;
        $this->edit_name = $shelter->name;
        $this->edit_address = $shelter->address;
        $this->edit_lat = (float) $shelter->lat;
        $this->edit_lng = (float) $shelter->lng;
        $this->edit_capacity = $shelter->capacity;
        $this->edit_contact = $shelter->contact;
        $this->edit_occupancy = $shelter->occupancy;
        // Status "penuh" dihitung otomatis dari okupansi, pada form tampil sebagai posko beroperasi
        $this->edit_status = $shelter->status === 'ditutup' ? 'ditutup' : 'aktif';
        $this->edit_close_reason = $shelter->close_reason ?? '';

        $this->showEditModal = true;
        $this->dispatch('render-shelter-edit-map', lat: (float) $shelter->lat, lng: (float) $shelter->lng);
    }

    /**
     * Tutup modal ubah posko.
     */
    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->editingShelterId = null;
        $this->resetEditForm();
        $this->resetValidation();
    }

    /**
     * Pesan kesalahan status lama tidak relevan lagi setelah pilihan status diganti.
     */
    public function updatedEditStatus(): void
    {
        $this->resetValidation(['edit_status', 'edit_close_reason']);
    }

    public function resetEditForm(): void
    {
        $this->edit_disaster_event_id = '';
        $this->edit_name = '';
        $this->edit_address = '';
        $this->edit_lat = -6.9935000;
        $this->edit_lng = 107.6250000;
        $this->edit_capacity = '';
        $this->edit_contact = '';
        $this->edit_occupancy = 0;
        $this->edit_status = 'aktif';
        $this->edit_close_reason = '';
    }

    /**
     * Simpan pembaruan data posko evakuasi.
     * Aturan bisnis:
     * - Hanya koordinator pemilik atau admin yang berhak mengubah
     * - Kapasitas tidak boleh lebih kecil dari jumlah pengungsi aktif saat ini
     * - Status "Ditutup" hanya dapat dipilih bila tidak ada pengungsi aktif disertai alasan
     */
    public function update(): void
    {
        $shelter = $this->findAuthorizedShelter((int) $this->editingShelterId);
        $minCapacity = max(1, (int) $shelter->occupancy);

        // Aturan bisnis: Status Ditutup hanya dapat dipilih bila occupancy == 0
        if ($this->edit_status === 'ditutup' && ! app(ShelterService::class)->canBeClosed($shelter)) {
            $this->addError('edit_status', "Posko tidak dapat ditutup karena masih terdapat {$shelter->occupancy} jiwa pengungsi aktif. Pengungsi harus dipindahkan atau dipulangkan terlebih dahulu.");

            return;
        }

        $this->validate([
            'edit_disaster_event_id' => [
                'required',
                'exists:disaster_events,id',
                function ($attribute, $value, $fail) use ($shelter) {
                    if ($value != $shelter->disaster_event_id) {
                        $event = DisasterEvent::find($value);
                        if (! $event || $event->status !== 'aktif') {
                            $fail('Kejadian bencana yang dipilih harus berstatus aktif.');
                        }
                    }
                },
            ],
            'edit_name' => 'required|string|max:150',
            'edit_address' => 'required|string|max:255',
            'edit_lat' => 'required|numeric|between:-90,90',
            'edit_lng' => 'required|numeric|between:-180,180',
            'edit_capacity' => [
                'required',
                'integer',
                'min:'.$minCapacity,
                'max:1000000',
            ],
            'edit_contact' => 'required|string|max:50',
            'edit_status' => 'required|in:aktif,penuh,ditutup',
            'edit_close_reason' => $this->edit_status === 'ditutup'
                ? 'required|string|min:5|max:255'
                : 'nullable|string|max:255',
        ], [
            'edit_disaster_event_id.required' => 'Pilih kejadian bencana terkait.',
            'edit_name.required' => 'Nama posko wajib diisi.',
            'edit_name.max' => 'Nama posko maksimal 150 karakter.',
            'edit_address.required' => 'Alamat posko wajib diisi.',
            'edit_lat.required' => 'Titik koordinat latitude wajib ditentukan.',
            'edit_lng.required' => 'Titik koordinat longitude wajib ditentukan.',
            'edit_capacity.required' => 'Kapasitas daya tampung posko wajib diisi.',
            'edit_capacity.min' => "Kapasitas posko tidak boleh lebih kecil dari jumlah pengungsi aktif saat ini ({$shelter->occupancy} jiwa).",
            'edit_capacity.max' => 'Kapasitas daya tampung maksimal 1.000.000 jiwa.',
            'edit_contact.required' => 'Nomor kontak narahubung posko wajib diisi.',
            'edit_status.required' => 'Status operasional posko wajib ditentukan.',
            'edit_status.in' => 'Pilihan status operasional posko tidak valid.',
            'edit_close_reason.required' => 'Alasan penutupan posko wajib diisi bila status posko Ditutup.',
            'edit_close_reason.min' => 'Alasan penutupan posko minimal 5 karakter.',
        ]);

        $newCap = (int) $this->edit_capacity;
        $newStatus = $this->edit_status;
        $closeReason = null;

        if ($this->edit_status === 'ditutup') {
            $newStatus = 'ditutup';
            $closeReason = trim($this->edit_close_reason);
        } else {
            // Penyesuaian otomatis status kapasitas jika tidak ditutup
            if ($shelter->occupancy >= $newCap) {
                $newStatus = 'penuh';
            } elseif ($this->edit_status === 'penuh' && $shelter->occupancy < $newCap) {
                $newStatus = 'aktif';
            }
            $closeReason = null;
        }

        $shelter->update([
            'disaster_event_id' => $this->edit_disaster_event_id,
            'name' => trim($this->edit_name),
            'address' => trim($this->edit_address),
            'lat' => (float) $this->edit_lat,
            'lng' => (float) $this->edit_lng,
            'capacity' => $newCap,
            'contact' => trim($this->edit_contact),
            'status' => $newStatus,
            'close_reason' => $closeReason,
        ]);

        $this->closeEditModal();
        $this->dispatch('shelter-updated');

        $statusMessage = $newStatus === 'ditutup' ? ' dan kini berstatus Ditutup' : '';
        $this->notification = [
            'type' => 'success',
            'message' => "Data posko '{$shelter->name}' berhasil diperbarui{$statusMessage}.",
        ];
    }

    /**
     * Buka modal konfirmasi penghapusan posko.
     */
    public function confirmDelete(int $shelterId): void
    {
        $shelter = $this->findAuthorizedShelter($shelterId);

        $this->deletingShelterId = $shelter->id;
        $this->deletingShelterName = $shelter->name;
        $this->deletingShelterBlockReasons = app(ShelterService::class)->deleteBlockReasons($shelter);
        $this->deletingShelterCanBeDeleted = $this->deletingShelterBlockReasons === [];
        $this->showDeleteModal = true;
    }

    /**
     * Tutup modal konfirmasi hapus posko.
     */
    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->deletingShelterId = null;
        $this->deletingShelterName = '';
        $this->deletingShelterCanBeDeleted = true;
        $this->deletingShelterBlockReasons = [];
    }

    /**
     * Alihkan dialog hapus ke form ubah dengan status "Ditutup" sudah terpilih.
     */
    public function closeShelterInstead(): void
    {
        $shelterId = (int) $this->deletingShelterId;

        $this->closeDeleteModal();
        $this->openEditModal($shelterId);
        $this->edit_status = 'ditutup';
    }

    /**
     * Hapus posko evakuasi.
     * Aturan bisnis PBI-04:
     * - Posko hanya dapat dihapus bila belum pernah memiliki pengungsi, kebutuhan, atau stok logistik.
     * - Bila sudah memiliki data terkait, posko hanya dapat ditutup.
     */
    public function destroy(): void
    {
        $shelter = $this->findAuthorizedShelter((int) $this->deletingShelterId);

        $blockReasons = app(ShelterService::class)->deleteBlockReasons($shelter);

        if ($blockReasons !== []) {
            $reasons = implode(', ', $blockReasons);
            $this->notification = [
                'type' => 'error',
                'message' => "Posko '{$shelter->name}' tidak dapat dihapus karena {$reasons}. Sesuai SOP, posko hanya dapat ditutup.",
            ];
            $this->closeDeleteModal();

            return;
        }

        $name = $shelter->name;
        $facilityPhotos = $shelter->facilities()->whereNotNull('photo_path')->pluck('photo_path')->all();

        $shelter->delete();

        if (! empty($facilityPhotos)) {
            Storage::disk('public')->delete($facilityPhotos);
        }

        $this->closeDeleteModal();
        $this->resetPage();
        $this->dispatch('shelter-deleted');

        $this->notification = [
            'type' => 'success',
            'message' => "Posko '{$name}' berhasil dihapus dari sistem.",
        ];
    }

    /**
     * Buka modal pembaruan okupansi pengungsi realtime.
     */
    public function openOccupancyModal(int $shelterId): void
    {
        $shelter = $this->findAuthorizedShelter($shelterId);

        $this->selectedShelterId = $shelter->id;
        $this->selectedShelterName = $shelter->name;
        $this->selectedShelterCapacity = $shelter->capacity;
        $this->newOccupancy = $shelter->occupancy;
        $this->showOccupancyModal = true;
    }

    /**
     * Tutup modal okupansi.
     */
    public function closeOccupancyModal(): void
    {
        $this->showOccupancyModal = false;
        $this->selectedShelterId = null;
        $this->selectedShelterName = '';
        $this->selectedShelterCapacity = 0;
        $this->newOccupancy = 0;
        $this->resetValidation();
    }

    /**
     * Simpan pembaruan jumlah pengungsi aktif dan sinkronkan status kapasitas posko.
     */
    public function updateOccupancy(): void
    {
        $shelter = $this->findAuthorizedShelter((int) $this->selectedShelterId);

        if ($shelter->status === 'ditutup') {
            $this->addError('newOccupancy', 'Posko yang sudah ditutup tidak dapat menerima pengungsi. Buka kembali posko terlebih dahulu.');

            return;
        }

        $this->validate([
            'newOccupancy' => ['required', 'integer', 'min:0', 'max:'.$shelter->capacity],
        ], [
            'newOccupancy.required' => 'Jumlah pengungsi aktif wajib diisi.',
            'newOccupancy.integer' => 'Jumlah pengungsi harus berupa bilangan bulat.',
            'newOccupancy.min' => 'Jumlah pengungsi tidak boleh kurang dari 0.',
            'newOccupancy.max' => "Jumlah pengungsi tidak boleh melebihi kapasitas posko ({$shelter->capacity} jiwa).",
        ]);

        $occupancyVal = (int) $this->newOccupancy;

        // Okupansi tidak boleh lebih rendah dari jumlah jiwa pengungsi yang masih aktif di posko ini.
        $activeMembers = (int) Refugee::query()
            ->where('shelter_id', $shelter->id)
            ->whereIn('status', ['di_posko', 'pindah'])
            ->sum('members');

        if ($occupancyVal < $activeMembers) {
            $this->addError('newOccupancy', "Jumlah pengungsi tidak boleh kurang dari {$activeMembers} jiwa, karena masih ada pengungsi aktif tercatat di posko ini.");

            return;
        }

        // Aturan sinkronisasi status:
        // Jika posko tidak dalam status 'ditutup', sesuaikan status aktif/penuh secara otomatis
        $newStatus = $shelter->status;
        if ($shelter->status !== 'ditutup') {
            if ($occupancyVal >= $shelter->capacity) {
                $newStatus = 'penuh';
            } elseif ($shelter->status === 'penuh' && $occupancyVal < $shelter->capacity) {
                $newStatus = 'aktif';
            }
        }

        $shelter->update([
            'occupancy' => $occupancyVal,
            'status' => $newStatus,
        ]);

        $this->closeOccupancyModal();
        $this->dispatch('shelter-updated');

        $this->notification = [
            'type' => 'success',
            'message' => "Okupansi posko '{$shelter->name}' berhasil diperbarui menjadi {$shelter->occupancy} jiwa ({$shelter->occupancy_percentage}% - {$shelter->capacity_status_label}).",
        ];
    }

    /**
     * Simpan data posko baru sesuai acceptance criteria PBI-04:
     * - Kejadian terkait harus aktif
     * - Kapasitas lebih dari 0
     * - Posko otomatis berstatus 'aktif'
     * - Pendaftar otomatis tercatat sebagai koordinator/pengelola
     */
    public function store(): void
    {
        $this->validate([
            'disaster_event_id' => [
                'required',
                'exists:disaster_events,id',
                function ($attribute, $value, $fail) {
                    $event = DisasterEvent::find($value);
                    if (! $event || $event->status !== 'aktif') {
                        $fail('Kejadian bencana yang dipilih harus berstatus aktif.');
                    }
                },
            ],
            'name' => 'required|string|max:150',
            'address' => 'required|string|max:255',
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'capacity' => 'required|integer|min:1|max:1000000',
            'contact' => 'required|string|max:50',
        ], [
            'disaster_event_id.required' => 'Pilih kejadian bencana terkait.',
            'name.required' => 'Nama posko wajib diisi.',
            'name.max' => 'Nama posko maksimal 150 karakter.',
            'address.required' => 'Alamat posko wajib diisi.',
            'lat.required' => 'Titik koordinat latitude wajib ditentukan.',
            'lng.required' => 'Titik koordinat longitude wajib ditentukan.',
            'capacity.required' => 'Kapasitas daya tampung posko wajib diisi.',
            'capacity.min' => 'Kapasitas daya tampung harus lebih dari 0 jiwa.',
            'capacity.max' => 'Kapasitas daya tampung maksimal 1.000.000 jiwa.',
            'contact.required' => 'Nomor kontak narahubung posko wajib diisi.',
        ]);

        $shelter = Shelter::create([
            'disaster_event_id' => $this->disaster_event_id,
            'coordinator_id' => auth()->id(),
            'name' => trim($this->name),
            'address' => trim($this->address),
            'lat' => (float) $this->lat,
            'lng' => (float) $this->lng,
            'capacity' => (int) $this->capacity,
            'occupancy' => 0,
            'contact' => trim($this->contact),
            'status' => 'aktif',
            'close_reason' => null,
        ]);

        $this->closeCreateModal();
        $this->dispatch('shelter-created');

        $this->notification = [
            'type' => 'success',
            'message' => "Posko '{$shelter->name}' berhasil didaftarkan dan berstatus Aktif.",
        ];
    }

    /**
     * Ambil objek posko dengan pemeriksaan otorisasi koordinator pemilik atau admin.
     */
    protected function findAuthorizedShelter(int $shelterId): Shelter
    {
        return Shelter::query()->managedBy(auth()->user())->findOrFail($shelterId);
    }

    /**
     * Buka modal detail posko beserta tab daftar fasilitas (PBI-05 / SCRUM-25).
     */
    public function openDetailModal(int $shelterId, string $tab = 'facilities'): void
    {
        $shelter = $this->findAuthorizedShelter($shelterId);

        $this->detailShelterId = $shelter->id;
        $this->detailActiveTab = in_array($tab, ['info', 'facilities']) ? $tab : 'facilities';
        $this->showDetailModal = true;
    }

    /**
     * Ganti tab aktif pada modal detail posko.
     */
    public function setDetailTab(string $tab): void
    {
        $this->detailActiveTab = in_array($tab, ['info', 'facilities']) ? $tab : 'facilities';
    }

    /**
     * Tutup modal detail posko.
     */
    public function closeDetailModal(): void
    {
        $this->showDetailModal = false;
        $this->detailShelterId = null;
    }

    /**
     * Tampilkan notifikasi dari komponen fasilitas dan segarkan ringkasan posko.
     */
    #[On('facility-changed')]
    public function showFacilityNotification(string $type, string $message): void
    {
        $this->notification = ['type' => $type, 'message' => $message];
    }

    /**
     * Ambil objek posko lengkap beserta fasilitas untuk modal detail.
     */
    public function getDetailShelterProperty(): ?Shelter
    {
        if (! $this->detailShelterId) {
            return null;
        }

        $user = auth()->user();

        // detailShelterId dapat dimanipulasi dari browser, jadi kepemilikan wajib diperiksa ulang
        return Shelter::with(['disasterEvent', 'coordinator', 'facilities'])
            ->managedBy($user)
            ->find($this->detailShelterId);
    }

    public function render()
    {
        $user = auth()->user();

        // Koordinator posko hanya melihat posko kelolaannya sendiri
        $query = Shelter::query()->managedBy($user)->with(['disasterEvent', 'coordinator', 'facilities']);

        // Filter pencarian teks
        if (! empty(trim($this->search))) {
            $searchTerm = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm)
                    ->orWhere('address', 'like', $searchTerm)
                    ->orWhere('contact', 'like', $searchTerm)
                    ->orWhereHas('disasterEvent', function ($sub) use ($searchTerm) {
                        $sub->where('name', 'like', $searchTerm);
                    });
            });
        }

        // Filter status posko
        if (! empty($this->statusFilter)) {
            $query->where('status', $this->statusFilter);
        }

        // Filter status kapasitas posko
        if (! empty($this->capacityFilter)) {
            $query->capacityStatus($this->capacityFilter);
        }

        // Filter kejadian bencana
        if (! empty($this->eventFilter)) {
            $query->where('disaster_event_id', $this->eventFilter);
        }

        // Kalkulasi ringkasan metrik kapasitas untuk kartu widget
        $allShelters = Shelter::query()->managedBy($user)->get();
        // Posko yang ditutup tidak lagi menyediakan daya tampung
        $operationalShelters = $allShelters->where('status', '!=', 'ditutup');
        $stats = [
            'total' => $allShelters->count(),
            'tersedia' => $allShelters->filter(fn ($s) => $s->capacity_status === 'tersedia')->count(),
            'hampir_penuh' => $allShelters->filter(fn ($s) => $s->capacity_status === 'hampir_penuh')->count(),
            'penuh' => $allShelters->filter(fn ($s) => $s->capacity_status === 'penuh')->count(),
            'ditutup' => $allShelters->filter(fn ($s) => $s->capacity_status === 'ditutup')->count(),
            'total_capacity' => $operationalShelters->sum('capacity'),
            'total_occupancy' => $operationalShelters->sum('occupancy'),
            'total_remaining' => $operationalShelters->sum('remaining_capacity'),
            'overall_percentage' => $operationalShelters->sum('capacity') > 0
                ? round(($operationalShelters->sum('occupancy') / $operationalShelters->sum('capacity')) * 100, 1)
                : 0.0,
        ];

        $shelters = $query->latest()->paginate(10);
        $activeEvents = DisasterEvent::active()->orderBy('name')->get();

        // Posko pada kejadian yang sudah tidak aktif tetap harus bisa diubah atau ditutup
        $editEvents = $activeEvents;
        if ($this->showEditModal && $this->edit_disaster_event_id && ! $activeEvents->contains('id', (int) $this->edit_disaster_event_id)) {
            $currentEvent = DisasterEvent::find($this->edit_disaster_event_id);
            $editEvents = $currentEvent ? $activeEvents->concat([$currentEvent]) : $activeEvents;
        }

        return view('livewire.admin.shelter-management', [
            'shelters' => $shelters,
            'activeEvents' => $activeEvents,
            'editEvents' => $editEvents,
            'stats' => $stats,
            'detailShelter' => $this->detailShelter,
        ]);
    }
}
