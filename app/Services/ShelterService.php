<?php

namespace App\Services;

use App\Models\Shelter;
use Illuminate\Support\Facades\DB;

/**
 * Aturan bisnis penutupan dan penghapusan posko (PBI-04).
 */
class ShelterService
{
    /**
     * Status "Ditutup" hanya dapat dipilih bila tidak ada pengungsi aktif.
     */
    public function canBeClosed(Shelter $shelter): bool
    {
        return (int) $shelter->occupancy === 0;
    }

    /**
     * Posko hanya dapat dihapus bila belum pernah memiliki pengungsi, kebutuhan, atau stok logistik.
     * Bila sudah memiliki riwayat data tersebut, posko hanya dapat ditutup.
     */
    public function canBeDeleted(Shelter $shelter): bool
    {
        return $this->deleteBlockReasons($shelter) === [];
    }

    /**
     * Daftar alasan yang memblokir penghapusan posko.
     *
     * @return list<string>
     */
    public function deleteBlockReasons(Shelter $shelter): array
    {
        $reasons = [];

        if ((int) $shelter->occupancy > 0) {
            $reasons[] = "masih menampung {$shelter->occupancy} jiwa pengungsi aktif";
        } elseif ($this->hasRecords('refugees', $shelter)) {
            $reasons[] = 'memiliki riwayat pencatatan data pengungsi';
        } elseif ($this->hasMovementHistory($shelter)) {
            $reasons[] = 'memiliki riwayat perpindahan pengungsi';
        }

        if ($this->hasRecords('aid_needs', $shelter)) {
            $reasons[] = 'memiliki data permohonan kebutuhan logistik';
        }

        if ($this->hasRecords('stocks', $shelter)) {
            $reasons[] = 'memiliki data inventaris/stok bantuan';
        }

        return $reasons;
    }

    private function hasRecords(string $table, Shelter $shelter): bool
    {
        return DB::table($table)->where('shelter_id', $shelter->id)->exists();
    }

    /**
     * Posko yang pernah menjadi asal atau tujuan perpindahan harus tetap tersimpan.
     */
    private function hasMovementHistory(Shelter $shelter): bool
    {
        return DB::table('refugee_movements')
            ->where('from_shelter_id', $shelter->id)
            ->orWhere('to_shelter_id', $shelter->id)
            ->exists();
    }
}
