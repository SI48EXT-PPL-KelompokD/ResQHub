<?php

namespace App\Policies;

use App\Models\MedicalReferral;
use App\Models\User;

class MedicalReferralPolicy
{
    public function create(User $user): bool
    {
        return $user->isNakes();
    }

    public function update(User $user, MedicalReferral $referral): bool
    {
        if ($user->isNakes()) {
            return true;
        }

        $shelterId = (int) $referral->healthCheck?->refugee?->shelter_id;

        return $user->isKoordinator() && $shelterId > 0 && $user->canManageShelter($shelterId);
    }

    public function cancel(User $user, MedicalReferral $referral): bool
    {
        return $user->isNakes();
    }
}
