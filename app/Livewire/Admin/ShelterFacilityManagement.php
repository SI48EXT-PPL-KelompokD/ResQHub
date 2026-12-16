<?php

namespace App\Livewire\Admin;

use App\Models\ActivityLog;
use App\Models\Shelter;
use App\Models\ShelterFacility;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Daftar dan form fasilitas satu posko (PBI-05), dipakai di modal detail posko.
 */
class ShelterFacilityManagement extends Component
{
    use WithFileUploads;

    protected const FACILITY_PHOTO_RULE = 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048';

    #[Locked]
    public int $shelterId;

    // Form state (Tambah / Edit Kondisi & Foto Fasilitas Posko - PBI-05 / SCRUM-25)
    public string $facilityFormMode = ''; // '' | 'create' | 'edit'

    public ?int $editingFacilityId = null;

    public string $facility_type = '';

    public $facility_units = 1;

    public $facility_capacity = 0;

    public string $facility_condition = 'baik';

    public string $facility_note = '';

    public $facility_photo = null;

    public ?string $existing_facility_photo_path = null;

    public bool $remove_existing_facility_photo = false;

    // Dialog konfirmasi hapus fasilitas (PBI-05 / SCRUM-25)
    public ?int $deletingFacilityId = null;

    public string $deletingFacilityLabel = '';

    public function mount(int $shelterId): void
    {
        $this->shelterId = $this->findAuthorizedShelter($shelterId)->id;
    }

    /**
     * Reset seluruh state form fasilitas posko.
     */
    protected function resetFacilityForm(): void
    {
        $this->deletingFacilityId = null;
        $this->deletingFacilityLabel = '';
        $this->facilityFormMode = '';
        $this->editingFacilityId = null;
        $this->facility_type = '';
        $this->facility_units = 1;
        $this->facility_capacity = 0;
        $this->facility_condition = 'baik';
        $this->facility_note = '';
        $this->facility_photo = null;
        $this->existing_facility_photo_path = null;
        $this->remove_existing_facility_photo = false;
        $this->resetValidation([
            'facility_type',
            'facility_units',
            'facility_capacity',
            'facility_condition',
            'facility_note',
            'facility_photo',
        ]);
    }

    /**
     * Buka form tambah fasilitas baru pada posko yang sedang dibuka.
     */
    public function openFacilityCreateForm(): void
    {
        $shelter = $this->findAuthorizedShelter($this->shelterId);
        $this->resetFacilityForm();

        // Pilih otomatis jenis fasilitas pertama yang belum terdaftar jika tersedia
        $existingTypes = $shelter->facilities()->pluck('type')->toArray();
        $availableTypes = array_diff(array_keys(ShelterFacility::TYPES), $existingTypes);
        $this->facility_type = ! empty($availableTypes) ? (string) reset($availableTypes) : '';

        $this->facilityFormMode = 'create';
    }

    /**
     * Buka form edit kondisi, jumlah, dan foto bukti fasilitas posko.
     */
    public function openFacilityEditForm(int $facilityId): void
    {
        $shelter = $this->findAuthorizedShelter($this->shelterId);
        $facility = ShelterFacility::where('shelter_id', $shelter->id)->findOrFail($facilityId);

        $this->resetFacilityForm();
        $this->editingFacilityId = $facility->id;
        $this->facility_type = $facility->type;
        $this->facility_units = $facility->units;
        $this->facility_capacity = $facility->capacity;
        $this->facility_condition = $facility->condition;
        $this->facility_note = (string) ($facility->note ?? '');
        $this->existing_facility_photo_path = $facility->photo_path;
        $this->facilityFormMode = 'edit';
    }

    /**
     * Batalkan input tambah/edit fasilitas dan kembali ke daftar fasilitas.
     */
    public function cancelFacilityForm(): void
    {
        $this->resetFacilityForm();
    }

    /**
     * Tandai foto fasilitas eksisting untuk dihapus saat disimpan.
     */
    public function markRemoveExistingFacilityPhoto(): void
    {
        $this->remove_existing_facility_photo = true;
        $this->existing_facility_photo_path = null;
    }

    /**
     * Pesan validasi foto bukti kondisi fasilitas.
     */
    protected function facilityPhotoMessages(): array
    {
        return [
            'facility_photo.image' => 'Bukti foto harus berupa file gambar yang valid.',
            'facility_photo.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WebP.',
            'facility_photo.max' => 'Ukuran file foto bukti kondisi maksimal 2 MB.',
        ];
    }

    /**
     * Periksa foto segera setelah dipilih agar pesan kesalahan selalu sesuai file terbaru.
     */
    public function updatedFacilityPhoto(): void
    {
        $this->resetValidation('facility_photo');
        $this->validateOnly('facility_photo', ['facility_photo' => self::FACILITY_PHOTO_RULE], $this->facilityPhotoMessages());
    }

    /**
     * Simpan fasilitas baru atau perbarui kondisi & foto bukti fasilitas posko (PBI-05 / SCRUM-25).
     */
    public function saveFacility(): void
    {
        $shelter = $this->findAuthorizedShelter($this->shelterId);
        $isEdit = $this->facilityFormMode === 'edit' && $this->editingFacilityId !== null;

        $uniqueRule = Rule::unique('shelter_facilities', 'type')
            ->where(fn ($q) => $q->where('shelter_id', $shelter->id));

        if ($isEdit) {
            $uniqueRule->ignore($this->editingFacilityId);
        }

        $this->validate([
            'facility_type' => [
                'required',
                Rule::in(array_keys(ShelterFacility::TYPES)),
                $uniqueRule,
            ],
            'facility_units' => 'required|integer|min:1|max:10000',
            'facility_capacity' => 'required|integer|min:0|max:100000',
            'facility_condition' => ['required', Rule::in(array_keys(ShelterFacility::CONDITIONS))],
            'facility_note' => 'nullable|string|max:255',
            'facility_photo' => self::FACILITY_PHOTO_RULE,
        ], [
            'facility_type.required' => 'Pilih jenis fasilitas posko.',
            'facility_type.in' => 'Jenis fasilitas posko tidak valid.',
            'facility_type.unique' => 'Jenis fasilitas ini sudah terdaftar pada posko ini (tidak boleh duplikat).',
            'facility_units.required' => 'Jumlah unit fasilitas wajib diisi.',
            'facility_units.integer' => 'Jumlah unit fasilitas harus berupa bilangan bulat.',
            'facility_units.min' => 'Jumlah unit fasilitas minimal 1.',
            'facility_capacity.required' => 'Kapasitas layanan fasilitas wajib diisi.',
            'facility_capacity.integer' => 'Kapasitas layanan harus berupa bilangan bulat.',
            'facility_capacity.min' => 'Kapasitas layanan tidak boleh negatif.',
            'facility_condition.required' => 'Pilih kondisi kelayakan fasilitas.',
            'facility_condition.in' => 'Kondisi fasilitas tidak valid.',
            'facility_note.max' => 'Catatan kondisi maksimal 255 karakter.',
            ...$this->facilityPhotoMessages(),
        ]);

        if ($isEdit) {
            $facility = ShelterFacility::where('shelter_id', $shelter->id)
                ->findOrFail($this->editingFacilityId);
            $oldPhotoPath = $facility->photo_path;
            $photoPath = $oldPhotoPath;

            if ($this->facility_photo) {
                $photoPath = $this->facility_photo->store('facilities', 'public');
            } elseif ($this->remove_existing_facility_photo) {
                $photoPath = null;
            }

            $facility->fill([
                'type' => $this->facility_type,
                'units' => (int) $this->facility_units,
                'capacity' => (int) $this->facility_capacity,
                'condition' => $this->facility_condition,
                'note' => trim($this->facility_note) !== '' ? trim($this->facility_note) : null,
                'photo_path' => $photoPath,
            ]);

            // Simpan perubahan nilai sebelum disimpan agar riwayat mencatat nilai lama dan baru
            $changes = [];
            foreach ($facility->getDirty() as $field => $newValue) {
                $changes[$field] = ['dari' => $facility->getOriginal($field), 'menjadi' => $newValue];
            }
            $facility->save();

            if (! empty($changes)) {
                ActivityLog::record(auth()->id(), $facility, 'fasilitas_diubah', [
                    'shelter_id' => $shelter->id,
                    'type' => $facility->type,
                    'fields' => $changes,
                ]);
            }

            // Foto lama baru dihapus setelah data baru berhasil tersimpan
            if ($oldPhotoPath && $oldPhotoPath !== $photoPath) {
                Storage::disk('public')->delete($oldPhotoPath);
            }

            $label = $facility->type_label;
            $actionMessage = $this->facility_condition === 'tidak_berfungsi'
                ? "Kondisi fasilitas '{$label}' diperbarui menjadi Tidak Berfungsi. Segera jadwalkan perbaikan!"
                : "Data dan kondisi fasilitas '{$label}' berhasil diperbarui.";
        } else {
            $photoPath = $this->facility_photo
                ? $this->facility_photo->store('facilities', 'public')
                : null;

            $facility = ShelterFacility::create([
                'shelter_id' => $shelter->id,
                'type' => $this->facility_type,
                'units' => (int) $this->facility_units,
                'capacity' => (int) $this->facility_capacity,
                'condition' => $this->facility_condition,
                'note' => trim($this->facility_note) !== '' ? trim($this->facility_note) : null,
                'photo_path' => $photoPath,
            ]);

            ActivityLog::record(auth()->id(), $facility, 'fasilitas_ditambahkan', [
                'shelter_id' => $shelter->id,
                'type' => $facility->type,
                'units' => $facility->units,
                'capacity' => $facility->capacity,
                'condition' => $facility->condition,
            ]);

            $actionMessage = "Fasilitas '{$facility->type_label}' berhasil ditambahkan ke posko '{$shelter->name}'.";
        }

        $this->resetFacilityForm();
        $this->notifyShelterPage($facility->condition === 'tidak_berfungsi' ? 'warning' : 'success', $actionMessage);
    }

    /**
     * Buka dialog konfirmasi hapus fasilitas posko (PBI-05 / SCRUM-25).
     */
    public function confirmDeleteFacility(int $facilityId): void
    {
        $shelter = $this->findAuthorizedShelter($this->shelterId);
        $facility = ShelterFacility::where('shelter_id', $shelter->id)->findOrFail($facilityId);

        $this->resetFacilityForm();
        $this->deletingFacilityId = $facility->id;
        $this->deletingFacilityLabel = $facility->type_label;
    }

    /**
     * Batalkan penghapusan fasilitas.
     */
    public function cancelDeleteFacility(): void
    {
        $this->deletingFacilityId = null;
        $this->deletingFacilityLabel = '';
    }

    /**
     * Hapus fasilitas yang tidak lagi tersedia. Riwayat tetap tercatat pada log aktivitas.
     */
    public function destroyFacility(): void
    {
        $shelter = $this->findAuthorizedShelter($this->shelterId);
        $facility = ShelterFacility::where('shelter_id', $shelter->id)->findOrFail($this->deletingFacilityId);

        $label = $facility->type_label;
        $photoPath = $facility->photo_path;

        // Log dicatat sebelum data dihapus, dengan salinan nilai terakhir fasilitas
        ActivityLog::record(auth()->id(), $facility, 'fasilitas_dihapus', [
            'shelter_id' => $shelter->id,
            'type' => $facility->type,
            'units' => $facility->units,
            'capacity' => $facility->capacity,
            'condition' => $facility->condition,
        ]);

        $facility->delete();

        if ($photoPath) {
            Storage::disk('public')->delete($photoPath);
        }

        $this->cancelDeleteFacility();
        $this->notifyShelterPage('success', "Fasilitas '{$label}' berhasil dihapus dari posko '{$shelter->name}'.");
    }

    /**
     * Ambil posko, hanya untuk koordinator pemilik atau admin.
     */
    protected function findAuthorizedShelter(int $shelterId): Shelter
    {
        $user = auth()->user();
        abort_unless($user && ($user->isKoordinator() || $user->isAdmin()), 403);

        return Shelter::query()->managedBy($user)->findOrFail($shelterId);
    }

    /**
     * Teruskan notifikasi ke halaman posko sekaligus perbarui ringkasan fasilitasnya.
     */
    protected function notifyShelterPage(string $type, string $message): void
    {
        $this->dispatch('facility-changed', type: $type, message: $message);
    }

    public function render()
    {
        return view('livewire.admin.shelter-facility-management', [
            'detailShelter' => $this->findAuthorizedShelter($this->shelterId)->load('facilities'),
        ]);
    }
}
