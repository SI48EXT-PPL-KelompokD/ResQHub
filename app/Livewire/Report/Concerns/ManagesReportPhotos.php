<?php

namespace App\Livewire\Report\Concerns;

use App\Models\DisasterReport;

/**
 * Mengelola pilihan foto laporan kejadian (JPG/PNG, maksimal 2 MB, maksimal 3 foto per laporan)
 * yang dipakai bersama oleh halaman buat dan ubah laporan.
 */
trait ManagesReportPhotos
{
    /** Foto baru terpilih yang akan disimpan bersama laporan. */
    public array $photos = [];

    /** Penampung pilihan file baru sebelum digabung ke $photos. */
    public array $newPhotos = [];

    public function updatedNewPhotos(): void
    {
        $this->validate([
            'newPhotos.*' => ['image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'newPhotos.*.image' => 'File harus berupa gambar.',
            'newPhotos.*.mimes' => 'Foto harus berformat JPG atau PNG.',
            'newPhotos.*.max' => 'Ukuran setiap foto maksimal 2 MB.',
        ]);

        $this->photos = array_values(array_merge($this->photos, $this->newPhotos));
        $this->newPhotos = [];

        $slots = $this->availablePhotoSlots();

        if (count($this->photos) > $slots) {
            $this->photos = array_slice($this->photos, 0, $slots);
            $this->addError('photos', 'Maksimal '.DisasterReport::MAX_PHOTOS.' foto per laporan.');
        }
    }

    public function removePhoto(int $index): void
    {
        unset($this->photos[$index]);
        $this->photos = array_values($this->photos);
    }

    /**
     * Jumlah foto baru yang masih boleh ditambahkan ke laporan.
     */
    protected function availablePhotoSlots(): int
    {
        return DisasterReport::MAX_PHOTOS;
    }
}
