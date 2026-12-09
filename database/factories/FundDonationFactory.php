<?php

namespace Database\Factories;

use App\Enums\FundDonationStatus;
use App\Models\DisasterEvent;
use App\Models\DonationAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class FundDonationFactory extends Factory
{
    public function definition(): array
    {
        $eventId = DisasterEvent::query()->value('id') ?? DisasterEvent::factory();

        return [
            'code' => 'DD-'.now()->format('ym').'-'.fake()->unique()->numerify('####'),
            'donor_id' => User::factory()->state(['role' => 'donatur']),
            'disaster_event_id' => $eventId,
            'donation_account_id' => DonationAccount::factory()->state(['disaster_event_id' => $eventId, 'is_active' => true]),
            'amount' => fake()->randomElement([50000, 100000, 250000, 500000, 1000000]),
            'is_anonymous' => false,
            'proof_path' => 'fund-proofs/sample-proof.jpg',
            'status' => FundDonationStatus::MenungguVerifikasi,
            'verified_by' => null,
            'verified_at' => null,
            'note' => null,
            'cancel_reason' => null,
        ];
    }

    public function anonymous(): static
    {
        return $this->state(['is_anonymous' => true]);
    }

    public function verified(?User $admin = null): static
    {
        return $this->state([
            'status' => FundDonationStatus::Terverifikasi,
            'verified_by' => $admin?->id ?? User::factory()->state(['role' => 'admin']),
            'verified_at' => now(),
            'note' => 'Dana masuk sesuai bukti transfer.',
        ]);
    }

    public function rejected(string $reason = 'Bukti transfer tidak terbaca', ?User $admin = null): static
    {
        return $this->state([
            'status' => FundDonationStatus::Ditolak,
            'verified_by' => $admin?->id ?? User::factory()->state(['role' => 'admin']),
            'verified_at' => now(),
            'note' => $reason,
        ]);
    }

    public function cancelled(string $reason = 'Salah memilih kejadian'): static
    {
        return $this->state([
            'status' => FundDonationStatus::Dibatalkan,
            'cancel_reason' => $reason,
        ]);
    }
}
