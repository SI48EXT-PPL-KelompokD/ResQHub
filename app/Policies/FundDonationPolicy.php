<?php

namespace App\Policies;

use App\Models\FundDonation;
use App\Models\User;

class FundDonationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isDonatur() || $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isDonatur();
    }

    public function view(User $user, FundDonation $donation): bool
    {
        return $user->isAdmin() || $this->owns($user, $donation);
    }

    public function update(User $user, FundDonation $donation): bool
    {
        return $this->owns($user, $donation) && $donation->isPending();
    }

    public function cancel(User $user, FundDonation $donation): bool
    {
        return $this->owns($user, $donation) && $donation->isPending();
    }

    public function verify(User $user, FundDonation $donation): bool
    {
        return $user->isAdmin() && $donation->isPending();
    }

    private function owns(User $user, FundDonation $donation): bool
    {
        return $user->isDonatur() && $donation->donor_id === $user->id;
    }
}
