<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Okupansi dan status kapasitas posko.
 */
trait HasShelterCapacity
{
    /**
     * Sisa kapasitas posko yang tersedia.
     */
    public function availableCapacity(): int
    {
        return max(0, $this->capacity - $this->occupancy);
    }

    /**
     * Cek apakah posko memiliki kapasitas yang cukup untuk jumlah jiwa tertentu.
     */
    public function hasCapacityFor(int $members): bool
    {
        if ($this->status === 'ditutup') {
            return false;
        }

        return ($this->occupancy + $members) <= $this->capacity;
    }

    /**
     * Cek apakah penambahan anggota akan melebihi kapasitas maksimal posko.
     */
    public function wouldExceedCapacity(int $additionalMembers): bool
    {
        return ($this->occupancy + $additionalMembers) > $this->capacity;
    }

    /**
     * Perbarui okupansi posko secara otomatis dan sinkronkan status aktif/penuh.
     */
    public function adjustOccupancy(int $delta): void
    {
        $newOccupancy = max(0, $this->occupancy + $delta);
        $this->occupancy = $newOccupancy;

        if ($this->status !== 'ditutup') {
            $this->status = $newOccupancy >= $this->capacity ? 'penuh' : 'aktif';
        }

        $this->save();
    }

    /**
     * Sisa kapasitas tampung jiwa yang masih tersedia.
     */
    public function getRemainingCapacityAttribute(): int
    {
        return max(0, $this->capacity - $this->occupancy);
    }

    /**
     * Persentase okupansi posko saat ini (0 - 100%).
     */
    public function getOccupancyPercentageAttribute(): float
    {
        if ($this->capacity <= 0) {
            return 0.0;
        }

        $percentage = round(($this->occupancy / $this->capacity) * 100, 1);

        // Posko yang belum benar-benar penuh tidak boleh tampil 100% akibat pembulatan
        return $this->occupancy < $this->capacity ? min(99.9, $percentage) : $percentage;
    }

    /**
     * Status kapasitas berdasarkan acceptance criteria:
     * - 'ditutup' jika status posko ditutup
     * - 'penuh' jika okupansi >= kapasitas
     * - 'hampir_penuh' jika okupansi 80% s.d. 99%
     * - 'tersedia' jika okupansi < 80%
     */
    public function getCapacityStatusAttribute(): string
    {
        if ($this->status === 'ditutup') {
            return 'ditutup';
        }

        if ($this->status === 'penuh' || $this->occupancy >= $this->capacity) {
            return 'penuh';
        }

        // Memakai rasio asli (tanpa pembulatan) agar selaras dengan scopeCapacityStatus
        if (($this->occupancy / $this->capacity) >= 0.8) {
            return 'hampir_penuh';
        }

        return 'tersedia';
    }

    /**
     * Label representasi status kapasitas untuk antarmuka pengguna.
     */
    public function getCapacityStatusLabelAttribute(): string
    {
        return match ($this->capacity_status) {
            'tersedia' => 'Tersedia (<80%)',
            'hampir_penuh' => 'Hampir Penuh (80-99%)',
            'penuh' => 'Penuh (100%)',
            'ditutup' => 'Ditutup',
            default => ucfirst($this->status),
        };
    }

    /**
     * Kelas CSS warna badge status kapasitas (Tailwind CSS).
     */
    public function getCapacityBadgeClassesAttribute(): string
    {
        return match ($this->capacity_status) {
            'penuh' => 'bg-red-50 text-red-700 border-red-200',
            'hampir_penuh' => 'bg-amber-50 text-amber-700 border-amber-200',
            'ditutup' => 'bg-slate-100 text-slate-600 border-slate-200',
            default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        };
    }

    /**
     * Scope filter berdasarkan status kapasitas posko evakuasi.
     */
    public function scopeCapacityStatus(Builder $query, string $status): Builder
    {
        return match ($status) {
            'tersedia' => $query->where('status', '!=', 'ditutup')
                                ->where('status', '!=', 'penuh')
                                ->whereRaw('(occupancy * 1.0 / NULLIF(capacity, 0)) < 0.8'),
            'hampir_penuh' => $query->where('status', '!=', 'ditutup')
                                     ->where('status', '!=', 'penuh')
                                     ->whereRaw('(occupancy * 1.0 / NULLIF(capacity, 0)) >= 0.8 AND (occupancy * 1.0 / NULLIF(capacity, 0)) < 1.0'),
            'penuh' => $query->where('status', '!=', 'ditutup')
                             ->where(function (Builder $sub) {
                                 $sub->where('status', 'penuh')
                                     ->orWhereRaw('occupancy >= capacity');
                             }),
            'ditutup' => $query->where('status', 'ditutup'),
            default => $query,
        };
    }
}
