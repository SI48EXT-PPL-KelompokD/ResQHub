<?php

namespace App\Policies;

use App\Models\Shelter;
use App\Models\SosRequest;
use App\Models\User;

class SosRequestPolicy
{
    /**
     * Warga melihat SOS miliknya, koordinator SOS pada kejadiannya, admin seluruh SOS.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isKoordinator() || $user->isWarga();
    }

    /**
     * SOS yang dibatalkan hanya dapat dilihat pemohon dan admin (audit).
     */
    public function view(User $user, SosRequest $sos): bool
    {
        return $user->isAdmin()
            || $this->owns($user, $sos)
            || (! $sos->isCancelled() && $this->coordinates($user, $sos));
    }

    public function create(User $user): bool
    {
        return $user->isWarga();
    }

    /**
     * Warga hanya dapat mengubah SOS miliknya yang masih berstatus Baru.
     */
    public function update(User $user, SosRequest $sos): bool
    {
        return $this->owns($user, $sos) && $sos->isNew();
    }

    /**
     * SOS dibatalkan dengan alasan, bukan dihapus.
     */
    public function cancel(User $user, SosRequest $sos): bool
    {
        return $this->owns($user, $sos) && $sos->isNew();
    }

    public function delete(User $user, SosRequest $sos): bool
    {
        return false;
    }

    public function updateStatus(User $user, SosRequest $sos): bool
    {
        return $sos->nextStatusesForCoordinator() !== [] && $this->coordinates($user, $sos);
    }

    private function owns(User $user, SosRequest $sos): bool
    {
        return (int) $sos->requester_id === (int) $user->id;
    }

    /**
     * Kejadian koordinator ditentukan dari posko yang dikelolanya.
     * SOS yang belum terkait kejadian, atau terkait kejadian yang belum memiliki posko,
     * terbuka untuk semua koordinator agar tidak terlewat. Sama dengan SosRequest::scopeForCoordinator().
     */
    private function coordinates(User $user, SosRequest $sos): bool
    {
        if (! $user->isKoordinator()) {
            return false;
        }

        return $sos->disaster_event_id === null
            || $user->managedShelters()->where('disaster_event_id', $sos->disaster_event_id)->exists()
            || ! Shelter::query()->where('disaster_event_id', $sos->disaster_event_id)->exists();
    }
}
