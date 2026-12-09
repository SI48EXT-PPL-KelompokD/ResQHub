<?php

namespace App\Services;

use App\Enums\FundDonationStatus;
use App\Models\ActivityLog;
use App\Models\DonationAccount;
use App\Models\FundDonation;
use App\Models\User;
use App\Notifications\FundDonationReviewed;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class FundDonationService
{
    public const PROOF_DISK = 'local';

    public const PROOF_DIR = 'fund-proofs';

    public function create(User $donor, array $data, UploadedFile $proof): FundDonation
    {
        $proofPath = $proof->store(self::PROOF_DIR, self::PROOF_DISK);

        try {
            return retry(3, fn () => DB::transaction(function () use ($donor, $data, $proofPath) {
                $account = $this->lockActiveAccount(
                    (int) $data['donation_account_id'],
                    (int) $data['disaster_event_id'],
                );

                $donation = FundDonation::create([
                    'code' => $this->generateCode(),
                    'donor_id' => $donor->id,
                    'disaster_event_id' => $account->disaster_event_id,
                    'donation_account_id' => $account->id,
                    'amount' => (float) $data['amount'],
                    'is_anonymous' => (bool) ($data['is_anonymous'] ?? false),
                    'proof_path' => $proofPath,
                    'status' => FundDonationStatus::MenungguVerifikasi,
                    'note' => $data['note'] ?? null,
                ]);

                ActivityLog::record($donor->id, $donation, 'created_fund_donation', [
                    'code' => $donation->code,
                    'disaster_event_id' => $donation->disaster_event_id,
                    'donation_account_id' => $donation->donation_account_id,
                    'amount' => (float) $donation->amount,
                    'is_anonymous' => $donation->is_anonymous,
                ]);

                return $donation;
            }), 0, fn ($e) => $e instanceof UniqueConstraintViolationException);
        } catch (\Throwable $e) {
            Storage::disk(self::PROOF_DISK)->delete($proofPath);
            throw $e;
        }
    }

    public function update(FundDonation $donation, User $actor, array $data, ?UploadedFile $proof = null): FundDonation
    {
        $newProofPath = $proof ? $proof->store(self::PROOF_DIR, self::PROOF_DISK) : null;
        $oldProofPath = null;

        try {
            $updated = DB::transaction(function () use ($donation, $actor, $data, $newProofPath, &$oldProofPath) {
                $fresh = FundDonation::query()->lockForUpdate()->findOrFail($donation->id);
                $this->assertPending($fresh);

                $payload = [
                    'amount' => (float) $data['amount'],
                    'is_anonymous' => (bool) ($data['is_anonymous'] ?? $fresh->is_anonymous),
                    'note' => array_key_exists('note', $data) ? $data['note'] : $fresh->note,
                ];

                if ($newProofPath !== null) {
                    $oldProofPath = $fresh->proof_path;
                    $payload['proof_path'] = $newProofPath;
                }

                $changes = [];
                foreach ($payload as $field => $value) {
                    $current = $field === 'amount' ? (float) $fresh->amount : $fresh->{$field};
                    if ($value !== $current) {
                        $changes[$field] = ['old' => $current, 'new' => $value];
                    }
                }

                if ($changes) {
                    $fresh->update($payload);
                    ActivityLog::record($actor->id, $fresh, 'updated_fund_donation', $changes);
                }

                return $fresh;
            });

            if ($oldProofPath && $oldProofPath !== $newProofPath) {
                Storage::disk(self::PROOF_DISK)->delete($oldProofPath);
            }

            return $updated;
        } catch (\Throwable $e) {
            if ($newProofPath) {
                Storage::disk(self::PROOF_DISK)->delete($newProofPath);
            }
            throw $e;
        }
    }

    public function cancel(FundDonation $donation, User $actor, string $reason): FundDonation
    {
        return DB::transaction(function () use ($donation, $actor, $reason) {
            $fresh = FundDonation::query()->lockForUpdate()->findOrFail($donation->id);
            $this->assertPending($fresh);

            $fresh->update([
                'status' => FundDonationStatus::Dibatalkan,
                'cancel_reason' => $reason,
            ]);

            ActivityLog::record($actor->id, $fresh, 'cancelled_fund_donation', [
                'code' => $fresh->code,
                'reason' => $reason,
            ]);

            return $fresh;
        });
    }

    public function review(FundDonation $donation, User $admin, FundDonationStatus $decision, ?string $note = null): FundDonation
    {
        if (! in_array($decision, [FundDonationStatus::Terverifikasi, FundDonationStatus::Ditolak], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Keputusan verifikasi tidak valid.',
            ]);
        }

        if ($decision === FundDonationStatus::Ditolak && blank($note)) {
            throw ValidationException::withMessages([
                'note' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($donation, $admin, $decision, $note) {
            $fresh = FundDonation::query()->lockForUpdate()->findOrFail($donation->id);
            $this->assertPending($fresh);

            $fresh->update([
                'status' => $decision,
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'note' => $note,
            ]);

            ActivityLog::record(
                $admin->id,
                $fresh,
                $decision === FundDonationStatus::Terverifikasi ? 'verified_fund_donation' : 'rejected_fund_donation',
                [
                    'code' => $fresh->code,
                    'amount' => (float) $fresh->amount,
                    'note' => $note,
                ],
            );

            $fresh->loadMissing('donor');
            if ($fresh->donor) {
                $fresh->donor->notify(new FundDonationReviewed($fresh));
            }

            return $fresh;
        });
    }

    /**
     * Ringkasan total dana terverifikasi dan jumlah donatur unik untuk satu kejadian bencana.
     *
     * @return array{total_amount: float, donor_count: int}
     */
    public function verifiedSummaryForEvent(int $eventId): array
    {
        $base = FundDonation::query()->forEvent($eventId)->verified();

        return [
            'total_amount' => (float) (clone $base)->sum('amount'),
            'donor_count' => (int) (clone $base)->distinct('donor_id')->count('donor_id'),
        ];
    }

    private function lockActiveAccount(int $accountId, int $eventId): DonationAccount
    {
        $account = DonationAccount::query()
            ->where('id', $accountId)
            ->where('disaster_event_id', $eventId)
            ->where('is_active', true)
            ->lockForUpdate()
            ->first();

        if (! $account) {
            throw ValidationException::withMessages([
                'donation_account_id' => 'Rekening tujuan tidak aktif atau tidak sesuai dengan kejadian yang dipilih.',
            ]);
        }

        return $account;
    }

    private function assertPending(FundDonation $donation): void
    {
        if (! $donation->isPending()) {
            throw ValidationException::withMessages([
                'status' => 'Donasi dana sudah tidak berstatus Menunggu Verifikasi.',
            ]);
        }
    }

    private function generateCode(): string
    {
        $prefix = 'DD-'.now()->format('ym').'-';

        $last = FundDonation::withTrashed()
            ->where('code', 'like', $prefix.'%')
            ->orderByDesc('code')
            ->lockForUpdate()
            ->value('code');

        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
