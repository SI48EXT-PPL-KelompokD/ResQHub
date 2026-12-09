<?php

namespace App\Policies;

use App\Models\AssemblyPoint;
use App\Models\User;

/**
 * Titik kumpul hanya dikelola oleh koordinator yang membuatnya (PBI-06).
 */
class AssemblyPointPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isKoordinator();
    }

    public function create(User $user): bool
    {
        return $user->isKoordinator();
    }

    public function update(User $user, AssemblyPoint $assemblyPoint): bool
    {
        return $this->owns($user, $assemblyPoint);
    }

    public function delete(User $user, AssemblyPoint $assemblyPoint): bool
    {
        return $this->owns($user, $assemblyPoint);
    }

    private function owns(User $user, AssemblyPoint $assemblyPoint): bool
    {
        return $user->isKoordinator()
            && $assemblyPoint->coordinator_id !== null
            && (int) $assemblyPoint->coordinator_id === (int) $user->id;
    }
}
